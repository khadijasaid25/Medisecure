<?php

namespace App\Controller\Admin;

use App\Entity\MedicalRecord;
use App\Repository\MedicalRecordRepository;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class DocumentController extends AbstractController
{
    #[Route('/admin/documents', name: 'admin_document_index', methods: ['GET'])]
    public function index(MedicalRecordRepository $repository): Response
    {
        return $this->render('admin/document/index.html.twig', [
            'records' => $repository->findBy([], ['uploadedAt' => 'DESC']),
        ]);
    }

    #[Route('/admin/documents/{id}/disponibilite', name: 'admin_document_toggle', methods: ['POST'])]
    public function toggle(
        MedicalRecord $document,
        Request $request,
        EntityManagerInterface $em,
        AuditLogger $audit
    ): Response {
        if (!$this->isCsrfTokenValid('record_' . $document->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $document->setIsAvailable(!$document->isAvailable());
        $em->flush();

        $audit->log(
            'DOCUMENT_AVAILABILITY_CHANGED',
            'MedicalRecord',
            $document->getId(),
            $document->isAvailable() ? 'Rendu disponible' : 'Rendu indisponible'
        );

        $this->addFlash('success', 'La disponibilité du document a été mise à jour.');

        return $this->redirectToRoute('admin_document_index');
    }
}