<?php

namespace App\Repository;

use App\Entity\Appointment;
use App\Entity\Doctor;
use App\Entity\User;
use App\Enum\AppointmentStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Appointment>
 */
class AppointmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Appointment::class);
    }

    /**
     * Heures de début des créneaux déjà pris ce jour-là pour ce médecin.
     * Un rendez-vous annulé ou refusé libère le créneau.
     *
     * @return string[] par exemple ['09:00', '09:30']
     */
    public function findTakenStartTimes(Doctor $doctor, \DateTimeImmutable $date): array
    {
        $appointments = $this->createQueryBuilder('a')
            ->andWhere('a.doctor = :doctor')
            ->andWhere('a.appointmentDate = :date')
            ->andWhere('a.status NOT IN (:freed)')
            ->setParameter('doctor', $doctor)
            ->setParameter('date', $date->format('Y-m-d'))
            ->setParameter('freed', [AppointmentStatus::CANCELLED, AppointmentStatus::REFUSED])
            ->getQuery()
            ->getResult();

        return array_map(
            fn (Appointment $a) => $a->getStartTime()->format('H:i'),
            $appointments
        );
    }

    /**
     * Rendez-vous à venir d'un patient (du plus proche au plus lointain).
     *
     * @return Appointment[]
     */
    public function findUpcomingForPatient(User $patient): array
    {
        $today = new \DateTimeImmutable('today');

        return $this->createQueryBuilder('a')
            ->andWhere('a.patient = :patient')
            ->andWhere('a.appointmentDate >= :today')
            ->andWhere('a.status IN (:active)')
            ->setParameter('patient', $patient)
            ->setParameter('today', $today->format('Y-m-d'))
            ->setParameter('active', [AppointmentStatus::PENDING, AppointmentStatus::CONFIRMED])
            ->orderBy('a.appointmentDate', 'ASC')
            ->addOrderBy('a.startTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Historique : tout ce qui n'est pas "à venir actif".
     *
     * @return Appointment[]
     */
    public function findHistoryForPatient(User $patient): array
    {
        $today = new \DateTimeImmutable('today');

        return $this->createQueryBuilder('a')
            ->andWhere('a.patient = :patient')
            ->andWhere('a.appointmentDate < :today OR a.status NOT IN (:active)')
            ->setParameter('patient', $patient)
            ->setParameter('today', $today->format('Y-m-d'))
            ->setParameter('active', [AppointmentStatus::PENDING, AppointmentStatus::CONFIRMED])
            ->orderBy('a.appointmentDate', 'DESC')
            ->addOrderBy('a.startTime', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche admin : tous les filtres sont facultatifs.
     *
     * @return Appointment[]
     */
    public function searchForAdmin(?int $doctorId, ?string $patient, ?string $date, ?string $status): array
    {
        $qb = $this->createQueryBuilder('a')
            ->innerJoin('a.doctor', 'd')->addSelect('d')
            ->innerJoin('a.patient', 'p')->addSelect('p')
            ->orderBy('a.appointmentDate', 'DESC')
            ->addOrderBy('a.startTime', 'DESC');

        if ($doctorId) {
            $qb->andWhere('d.id = :doctorId')->setParameter('doctorId', $doctorId);
        }

        if ($patient) {
            $qb->andWhere('p.firstName LIKE :patient OR p.lastName LIKE :patient OR p.email LIKE :patient')
               ->setParameter('patient', '%' . $patient . '%');
        }

        if ($date) {
            $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($day) {
                $qb->andWhere('a.appointmentDate = :date')->setParameter('date', $day->format('Y-m-d'));
            }
        }

        if ($status) {
            $enum = AppointmentStatus::tryFrom($status);
            if ($enum) {
                $qb->andWhere('a.status = :status')->setParameter('status', $enum);
            }
        }

        return $qb->getQuery()->getResult();
    }
}