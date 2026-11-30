<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/patients')]
#[IsGranted('ROLE_ADMIN')]
class PatientController extends AbstractController
{
    #[Route('', name: 'admin_patient_index', methods: ['GET'])]
    public function index(Request $request, UserRepository $repository): Response
    {
        $term = trim((string) $request->query->get('q', ''));

        return $this->render('admin/patient/index.html.twig', [
            'patients' => $repository->searchPatients($term ?: null),
            'term' => $term,
        ]);
    }

    #[Route('/{id}', name: 'admin_patient_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(User $patient): Response
    {
        return $this->render('admin/patient/show.html.twig', [
            'patient' => $patient,
        ]);
    }

    #[Route('/{id}/basculer', name: 'admin_patient_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggle(User $patient, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        if (!$this->isCsrfTokenValid('toggle_' . $patient->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('admin_patient_index');
        }

        // On ne bloque jamais un administrateur (ni soi-même)
        if (in_array('ROLE_ADMIN', $patient->getRoles(), true) || $patient === $this->getUser()) {
            $this->addFlash('danger', 'Ce compte ne peut pas être bloqué.');

            return $this->redirectToRoute('admin_patient_index');
        }

        $patient->setIsActive(!$patient->isActive());
        $em->flush();

        $audit->log(
            $patient->isActive() ? 'USER_UNBLOCKED' : 'USER_BLOCKED',
            'User',
            $patient->getId(),
            $patient->getEmail()
        );

        $this->addFlash('success', $patient->isActive() ? 'Compte débloqué.' : 'Compte bloqué.');

        return $this->redirectToRoute('admin_patient_index');
    }
}