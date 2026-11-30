<?php

namespace App\Controller\Admin;

use App\Entity\Appointment;
use App\Entity\Doctor;
use App\Entity\Specialty;
use App\Entity\User;
use App\Enum\AppointmentStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        // 1. Compteurs
        $patients = (int) $em->getRepository(User::class)->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles NOT LIKE :admin')
            ->setParameter('admin', '%ROLE_ADMIN%')
            ->getQuery()->getSingleScalarResult();

        $doctors = $em->getRepository(Doctor::class)->count([]);
        $specialties = $em->getRepository(Specialty::class)->count([]);
        $appointmentRepo = $em->getRepository(Appointment::class);
        $appointmentsTotal = $appointmentRepo->count([]);

        // 2. Répartition par statut
        $statusRows = $appointmentRepo->createQueryBuilder('a')
            ->select('a.status AS status, COUNT(a.id) AS total')
            ->groupBy('a.status')
            ->getQuery()->getArrayResult();

        $byStatus = [];
        foreach ($statusRows as $row) {
            $value = $row['status'] instanceof \BackedEnum ? $row['status']->value : (string) $row['status'];
            $byStatus[$value] = (int) $row['total'];
        }

        $statusLabels = [];
        $statusValues = [];
        foreach (AppointmentStatus::cases() as $case) {
            $statusLabels[] = $case->label();
            $statusValues[] = $byStatus[$case->value] ?? 0;
        }

        // 3. Répartition par spécialité
        $specialtyRows = $appointmentRepo->createQueryBuilder('a')
            ->select('s.name AS name, COUNT(a.id) AS total')
            ->join('a.doctor', 'd')
            ->join('d.specialty', 's')
            ->groupBy('s.name')
            ->orderBy('total', 'DESC')
            ->getQuery()->getArrayResult();

        $specialtyLabels = array_map(static fn (array $r) => $r['name'], $specialtyRows);
        $specialtyValues = array_map(static fn (array $r) => (int) $r['total'], $specialtyRows);

        // 4. Rendez-vous par mois (6 derniers mois)
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $months[(new \DateTimeImmutable('first day of this month'))->modify("-$i month")->format('Y-m')] = 0;
        }

        $dates = $appointmentRepo->createQueryBuilder('a')
            ->select('a.appointmentDate AS d')
            ->where('a.appointmentDate >= :from')
            ->setParameter('from', new \DateTimeImmutable('first day of -5 month midnight'))
            ->getQuery()->getArrayResult();

        foreach ($dates as $row) {
            $key = $row['d']->format('Y-m');
            if (isset($months[$key])) {
                $months[$key]++;
            }
        }

        $monthLabels = array_map(
            static fn (string $k) => \DateTimeImmutable::createFromFormat('Y-m-d', $k . '-01')->format('m/Y'),
            array_keys($months)
        );

        // 5. Derniers rendez-vous
        $latest = $appointmentRepo->findBy([], ['createdAt' => 'DESC'], 5);

        return $this->render('admin/dashboard/index.html.twig', [
            'counters' => [
                'patients' => $patients,
                'doctors' => $doctors,
                'specialties' => $specialties,
                'appointments' => $appointmentsTotal,
                'pending' => $byStatus[AppointmentStatus::PENDING->value] ?? 0,
                'confirmed' => $byStatus[AppointmentStatus::CONFIRMED->value] ?? 0,
                'cancelled' => $byStatus[AppointmentStatus::CANCELLED->value] ?? 0,
            ],
            'monthLabels' => $monthLabels,
            'monthValues' => array_values($months),
            'specialtyLabels' => $specialtyLabels,
            'specialtyValues' => $specialtyValues,
            'statusLabels' => $statusLabels,
            'statusValues' => $statusValues,
            'latest' => $latest,
        ]);
    }
}