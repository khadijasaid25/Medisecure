<?php

namespace App\Controller\Admin;

use App\Entity\Specialty;
use App\Form\SpecialtyType;
use App\Repository\SpecialtyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/specialites')]
#[IsGranted('ROLE_ADMIN')]
class SpecialtyController extends AbstractController
{
    #[Route('', name: 'admin_specialty_index', methods: ['GET'])]
    public function index(SpecialtyRepository $repository): Response
    {
        return $this->render('admin/specialty/index.html.twig', [
            'specialties' => $repository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/nouvelle', name: 'admin_specialty_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $specialty = new Specialty();
        $form = $this->createForm(SpecialtyType::class, $specialty);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($specialty);
            $em->flush();

            $this->addFlash('success', 'Spécialité ajoutée.');

            return $this->redirectToRoute('admin_specialty_index');
        }

        return $this->render('admin/specialty/form.html.twig', [
            'form' => $form,
            'title' => 'Ajouter une spécialité',
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_specialty_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Specialty $specialty, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(SpecialtyType::class, $specialty);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Spécialité modifiée.');

            return $this->redirectToRoute('admin_specialty_index');
        }

        return $this->render('admin/specialty/form.html.twig', [
            'form' => $form,
            'title' => 'Modifier la spécialité',
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_specialty_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Specialty $specialty, Request $request, EntityManagerInterface $em): Response
    {
        // 1. Protection CSRF : le jeton doit être valide
        if (!$this->isCsrfTokenValid('delete_specialty_' . $specialty->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('admin_specialty_index');
        }

        // 2. Règle métier : interdit si la spécialité est utilisée
        if (count($specialty->getDoctors()) > 0) {
            $this->addFlash('danger', 'Impossible de supprimer : cette spécialité est utilisée par des médecins.');

            return $this->redirectToRoute('admin_specialty_index');
        }

        $em->remove($specialty);
        $em->flush();

        $this->addFlash('success', 'Spécialité supprimée.');

        return $this->redirectToRoute('admin_specialty_index');
    }
}