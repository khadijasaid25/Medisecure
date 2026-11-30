<?php

namespace App\Controller\Admin;

use App\Entity\Appointment;
use App\Enum\AppointmentStatus;
use App\Repository\AppointmentRepository;
use App\Repository\DoctorRepository;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/rendez-vous')]
#[IsGranted('ROLE_ADMIN')]
class AppointmentController extends AbstractController
{
    #[Route('', name: 'admin_appointment_index', methods: ['GET'])]
    public function index(
        Request $request,
        AppointmentRepository $repository,
        DoctorRepository $doctorRepository
    ): Response {
        $doctorId = $request->query->getInt('doctor');
        $patient = trim((string) $request->query->get('patient', ''));
        $date = trim((string) $request->query->get('date', ''));
        $status = trim((string) $request->query->get('status', ''));

        return $this->render('admin/appointment/index.html.twig', [
            'appointments' => $repository->searchForAdmin(
                $doctorId ?: null,
                $patient ?: null,
                $date ?: null,
                $status ?: null
            ),
            'doctors' => $doctorRepository->findBy([], ['lastName' => 'ASC']),
            'statuses' => AppointmentStatus::cases(),
            'filters' => [
                'doctor' => $doctorId,
                'patient' => $patient,
                'date' => $date,
                'status' => $status,
            ],
        ]);
    }

    #[Route('/{id}', name: 'admin_appointment_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Appointment $appointment): Response
    {
        return $this->render('admin/appointment/show.html.twig', [
            'appointment' => $appointment,
        ]);
    }

    #[Route('/{id}/statut/{action}', name: 'admin_appointment_status', requirements: ['id' => '\d+', 'action' => 'confirmer|refuser|annuler'], methods: ['POST'])]
    public function changeStatus(
        Appointment $appointment,
        string $action,
        Request $request,
        EntityManagerInterface $em,
        AuditLogger $audit
    ): Response {
        if (!$this->isCsrfTokenValid('status_' . $appointment->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('admin_appointment_index');
        }

        $current = $appointment->getStatus();

        // Transitions autorisées
        $newStatus = match (true) {
            $action === 'confirmer' && $current === AppointmentStatus::PENDING => AppointmentStatus::CONFIRMED,
            $action === 'refuser' && $current === AppointmentStatus::PENDING => AppointmentStatus::REFUSED,
            $action === 'annuler' && in_array($current, [AppointmentStatus::PENDING, AppointmentStatus::CONFIRMED], true) => AppointmentStatus::CANCELLED,
            default => null,
        };

        if (!$newStatus) {
            $this->addFlash('danger', 'Action impossible pour le statut actuel.');

            return $this->redirectToRoute('admin_appointment_index');
        }

        $oldLabel = $current->label();

        $appointment->setStatus($newStatus);
        $appointment->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $audit->log(
            'APPOINTMENT_STATUS_CHANGED',
            'Appointment',
            $appointment->getId(),
            $oldLabel . ' → ' . $newStatus->label()
        );

        $this->addFlash('success', 'Statut mis à jour : ' . $newStatus->label() . '.');

        return $this->redirectToRoute('admin_appointment_index');
    }
}