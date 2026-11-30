<?php

namespace App\Controller;

use App\Entity\Appointment;
use App\Entity\Doctor;
use App\Service\SlotGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PATIENT')]
class BookingController extends AbstractController
{
    #[Route('/medecins/{id}/reserver', name: 'app_booking', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function book(
        Doctor $doctor,
        Request $request,
        SlotGenerator $slotGenerator,
        EntityManagerInterface $em
    ): Response {
        $dateString = (string) $request->query->get('date', (new \DateTimeImmutable('today'))->format('Y-m-d'));
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateString);

        // Date invalide : on revient à aujourd'hui
        if (!$date) {
            $date = new \DateTimeImmutable('today');
        }

        $slots = $slotGenerator->getFreeSlots($doctor, $date);

        if ($request->isMethod('POST')) {
            // 1. Jeton CSRF
            if (!$this->isCsrfTokenValid('book_' . $doctor->getId(), (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Jeton de sécurité invalide.');

                return $this->redirectToRoute('app_booking', ['id' => $doctor->getId()]);
            }

            $postedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $request->request->get('date'));
            $time = (string) $request->request->get('time');
            $reason = trim((string) $request->request->get('reason'));

            // 2. Validation des données
            if (!$postedDate || $reason === '' || mb_strlen($reason) > 1000) {
                $this->addFlash('danger', 'Date ou motif invalide.');

                return $this->redirectToRoute('app_booking', ['id' => $doctor->getId()]);
            }

            // 3. Le créneau doit être dans la liste des créneaux libres (anti-double réservation, anti-date passée)
            $freeSlots = $slotGenerator->getFreeSlots($doctor, $postedDate);
            if (!in_array($time, $freeSlots, true)) {
                $this->addFlash('danger', 'Ce créneau n\'est plus disponible. Choisis-en un autre.');

                return $this->redirectToRoute('app_booking', [
                    'id' => $doctor->getId(),
                    'date' => $postedDate->format('Y-m-d'),
                ]);
            }

            // 4. Création du rendez-vous
            $start = \DateTimeImmutable::createFromFormat('!H:i', $time);
            $end = $start->add(new \DateInterval('PT' . $doctor->getSlotDuration() . 'M'));

            $appointment = new Appointment();
            $appointment->setPatient($this->getUser())
                ->setDoctor($doctor)
                ->setAppointmentDate($postedDate)
                ->setStartTime($start)
                ->setEndTime($end)
                ->setReason($reason);

            $em->persist($appointment);
            $em->flush();

            $this->addFlash('success', 'Rendez-vous demandé. Il est en attente de confirmation.');

            return $this->redirectToRoute('patient_appointments');
        }

        return $this->render('booking/book.html.twig', [
            'doctor' => $doctor,
            'date' => $date,
            'slots' => $slots,
            'minDate' => (new \DateTimeImmutable('today'))->format('Y-m-d'),
        ]);
    }
}