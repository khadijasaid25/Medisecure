<?php

namespace App\Controller\Admin;

use App\Entity\Doctor;
use App\Form\DoctorType;
use App\Repository\DoctorRepository;
use App\Service\AuditLogger;
use App\Service\PhotoUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/medecins')]
#[IsGranted('ROLE_ADMIN')]
class DoctorController extends AbstractController
{
    #[Route('', name: 'admin_doctor_index', methods: ['GET'])]
    public function index(DoctorRepository $repository): Response
    {
        return $this->render('admin/doctor/index.html.twig', [
            'doctors' => $repository->findBy([], ['lastName' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'admin_doctor_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, PhotoUploader $uploader, AuditLogger $audit): Response
    {
        $doctor = new Doctor();
        $form = $this->createForm(DoctorType::class, $doctor);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photo = $form->get('photo')->getData();
            if ($photo) {
                $doctor->setPhoto($uploader->upload($photo));
            }

            $em->persist($doctor);
            $em->flush();

            $audit->log(
                'DOCTOR_CREATED',
                'Doctor',
                $doctor->getId(),
                $doctor->getFirstName() . ' ' . $doctor->getLastName()
            );

            $this->addFlash('success', 'Médecin ajouté.');

            return $this->redirectToRoute('admin_doctor_index');
        }

        return $this->render('admin/doctor/form.html.twig', [
            'form' => $form,
            'title' => 'Ajouter un médecin',
            'doctor' => $doctor,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_doctor_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Doctor $doctor, Request $request, EntityManagerInterface $em, PhotoUploader $uploader, AuditLogger $audit): Response
    {
        $form = $this->createForm(DoctorType::class, $doctor);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photo = $form->get('photo')->getData();
            if ($photo) {
                $uploader->remove($doctor->getPhoto());
                $doctor->setPhoto($uploader->upload($photo));
            }

            $em->flush();

            $audit->log(
                'DOCTOR_UPDATED',
                'Doctor',
                $doctor->getId(),
                $doctor->getFirstName() . ' ' . $doctor->getLastName()
            );

            $this->addFlash('success', 'Médecin modifié.');

            return $this->redirectToRoute('admin_doctor_index');
        }

        return $this->render('admin/doctor/form.html.twig', [
            'form' => $form,
            'title' => 'Modifier le médecin',
            'doctor' => $doctor,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_doctor_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Doctor $doctor, Request $request, EntityManagerInterface $em, PhotoUploader $uploader, AuditLogger $audit): Response
    {
        if (!$this->isCsrfTokenValid('delete_doctor_' . $doctor->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('admin_doctor_index');
        }

        if (count($doctor->getAppointments()) > 0) {
            $this->addFlash('danger', 'Impossible de supprimer : ce médecin a des rendez-vous.');

            return $this->redirectToRoute('admin_doctor_index');
        }

        // L'identifiant disparaît après remove() + flush() : on le garde avant
        $doctorId = $doctor->getId();
        $doctorName = $doctor->getFirstName() . ' ' . $doctor->getLastName();

        $uploader->remove($doctor->getPhoto());
        $em->remove($doctor);
        $em->flush();

        $audit->log('DOCTOR_DELETED', 'Doctor', $doctorId, $doctorName);

        $this->addFlash('success', 'Médecin supprimé.');

        return $this->redirectToRoute('admin_doctor_index');
    }
}