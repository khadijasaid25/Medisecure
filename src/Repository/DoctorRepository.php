<?php

namespace App\Repository;

use App\Entity\Doctor;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Doctor>
 */
class DoctorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Doctor::class);
    }

    /**
     * Recherche des médecins selon des critères facultatifs.
     * Les valeurs passent par setParameter() : requêtes paramétrées,
     * donc aucune injection SQL possible.
     *
     * @return Doctor[]
     */
    public function search(?string $name, ?int $specialtyId, ?string $location): array
    {
        $qb = $this->createQueryBuilder('d')
            ->innerJoin('d.specialty', 's')
            ->addSelect('s')
            ->orderBy('d.lastName', 'ASC');

        if ($name) {
            $qb->andWhere('d.firstName LIKE :name OR d.lastName LIKE :name')
               ->setParameter('name', '%' . $name . '%');
        }

        if ($specialtyId) {
            $qb->andWhere('s.id = :specialtyId')
               ->setParameter('specialtyId', $specialtyId);
        }

        if ($location) {
            $qb->andWhere('d.address LIKE :location')
               ->setParameter('location', '%' . $location . '%');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Quelques médecins pour la page d'accueil.
     *
     * @return Doctor[]
     */
    public function findFeatured(int $limit = 4): array
    {
        return $this->createQueryBuilder('d')
            ->orderBy('d.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}