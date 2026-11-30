<?php

namespace App\Controller\Patient;

use App\Entity\MedicalRecord;
use App\Form\MedicalRecordType;
use App\Repository\MedicalRecordRepository;
use App\Security\MedicalRecordVoter;
use App\Service\AuditLogger;
use App\Service\DocumentStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/patient/documents')]
#[IsGranted('ROLE_PATIENT')]
class DocumentController extends AbstractController
{
    #[Route('', name: 'patient_documents', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        MedicalRecordRepository $repository,
        EntityManagerInterface $em,
        DocumentStorage $storage,
        AuditLogger $audit
    ): Response {
        $record = new MedicalRecord();
        $form = $this->createForm(MedicalRecordType::class, $record);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('file')->getData();

            // Les infos du fichier viennent du serveur, jamais du formulaire
            $record->setFileName($file->getClientOriginalName());
            $record->setMimeType($file->getMimeType() ?: 'application/pdf');
            $record->setFileSize((int) $file->getSize());
            $record->setFilePath($storage->store($file));
            $record->setPatient($this->getUser());

            $em->persist($record);
            $em->flush();

            $audit->log(
                'DOCUMENT_UPLOADED',
                'MedicalRecord',
                $record->getId(),
                $record->getTitle()
            );

            $this->addFlash('success', 'Document ajouté.');

            return $this->redirectToRoute('patient_documents');
        }

        return $this->render('patient/documents.html.twig', [
            'form' => $form,
            'records' => $repository->findBy(['patient' => $this->getUser()], ['uploadedAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}/telecharger', name: 'patient_document_download', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function download(MedicalRecord $record, DocumentStorage $storage): Response
    {
        $this->denyAccessUnlessGranted(MedicalRecordVoter::DOWNLOAD, $record);

        if (!$record->isAvailable()) {
            $this->addFlash('danger', 'Ce document est temporairement indisponible.');

            return $this->redirectToRoute('patient_documents');
        }
        $path = $storage->path($record->getFilePath());
        if (!is_file($path)) {
            throw $this->createNotFoundException();
        }

        $response = new BinaryFileResponse($path);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            preg_replace('/[^A-Za-z0-9._ -]/', '_', $record->getFileName())
        );

        return $response;
    }

    #[Route('/{id}/supprimer', name: 'patient_document_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        MedicalRecord $record,
        Request $request,
        EntityManagerInterface $em,
        DocumentStorage $storage,
        AuditLogger $audit
    ): Response {
        $this->denyAccessUnlessGranted(MedicalRecordVoter::DELETE, $record);

        if (!$this->isCsrfTokenValid('delete_record_' . $record->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('patient_documents');
        }

        // L'identifiant disparaît après remove() + flush() : on le garde avant
        $recordId = $record->getId();
        $recordTitle = $record->getTitle();

        $storage->remove($record->getFilePath());
        $em->remove($record);
        $em->flush();

        $audit->log('DOCUMENT_DELETED', 'MedicalRecord', $recordId, $recordTitle);

        $this->addFlash('success', 'Document supprimé.');

        return $this->redirectToRoute('patient_documents');
    }
}