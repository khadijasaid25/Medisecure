<?php

namespace App\Controller\Patient;

use App\Entity\Appointment;
use App\Enum\AppointmentStatus;
use App\Repository\AppointmentRepository;
use App\Security\AppointmentVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/patient/rendez-vous')]
#[IsGranted('ROLE_PATIENT')]
class AppointmentController extends AbstractController
{
    #[Route('', name: 'patient_appointments', methods: ['GET'])]
    public function index(AppointmentRepository $repository): Response
    {
        $user = $this->getUser();

        return $this->render('patient/appointment/index.html.twig', [
            'upcoming' => $repository->findUpcomingForPatient($user),
            'history' => $repository->findHistoryForPatient($user),
        ]);
    }

    #[Route('/{id}/annuler', name: 'patient_appointment_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(Appointment $appointment, Request $request, EntityManagerInterface $em): Response
    {
        // 1. Droit d'accès : propriétaire + rendez-vous annulable (sinon 403)
        $this->denyAccessUnlessGranted(AppointmentVoter::CANCEL, $appointment);

        // 2. Protection CSRF
        if (!$this->isCsrfTokenValid('cancel_' . $appointment->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('patient_appointments');
        }

        $appointment->setStatus(AppointmentStatus::CANCELLED);
        $appointment->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $this->addFlash('success', 'Rendez-vous annulé.');

        return $this->redirectToRoute('patient_appointments');
    }
}
