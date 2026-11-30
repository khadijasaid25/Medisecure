<?php

namespace App\Controller\Admin;

use App\Repository\AuditLogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AuditController extends AbstractController
{
    #[Route('/admin/audit', name: 'admin_audit_index', methods: ['GET'])]
    public function index(Request $request, AuditLogRepository $repository): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $perPage = 25;

        $logs = $repository->findBy([], ['createdAt' => 'DESC'], $perPage, ($page - 1) * $perPage);
        $total = $repository->count([]);

        return $this->render('admin/audit/index.html.twig', [
            'logs' => $logs,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ]);
    }
}