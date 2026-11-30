<?php

namespace App\DataFixtures;

use App\Entity\Doctor;
use App\Entity\Specialty;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // ---------- 1. Les comptes de test ----------
        $admin = new User();
        $admin->setEmail('admin@medisecure.com')
            ->setFirstName('Admin')
            ->setLastName('MediSecure')
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'Admin1234'));
        $manager->persist($admin);

        $patient = new User();
        $patient->setEmail('patient@test.com')
            ->setFirstName('Sarra')
            ->setLastName('Test')
            ->setPhone('+216 20 000 000')
            ->setRoles(['ROLE_PATIENT']);
        $patient->setPassword($this->hasher->hashPassword($patient, 'Test1234'));
        $manager->persist($patient);

        // ---------- 2. Les spécialités ----------
        $specialtiesData = [
            'Médecine générale' => 'Suivi médical global, prévention et premier recours.',
            'Cardiologie'       => 'Diagnostic et traitement des maladies du cœur et des vaisseaux.',
            'Dermatologie'      => 'Soins de la peau, des cheveux et des ongles.',
            'Pédiatrie'         => 'Santé et suivi des nourrissons, enfants et adolescents.',
            'Ophtalmologie'     => 'Santé des yeux et correction de la vue.',
            'Dentisterie'       => 'Soins dentaires, prévention et orthodontie.',
        ];

        $specialties = [];
        foreach ($specialtiesData as $name => $description) {
            $specialty = new Specialty();
            $specialty->setName($name)->setDescription($description);
            $manager->persist($specialty);
            $specialties[$name] = $specialty;
        }

        // ---------- 3. Les médecins ----------
        // [prénom, nom, spécialité, adresse, début, fin, durée du créneau (min)]
        $doctorsData = [
            ['Amine',  'Ben Ali',   'Médecine générale', '12 Avenue Habib Bourguiba, Tunis', '08:00', '16:00', 30],
            ['Leila',  'Trabelsi',  'Médecine générale', '5 Rue de Marseille, Tunis',        '09:00', '17:00', 20],
            ['Karim',  'Jebali',    'Cardiologie',       '20 Avenue de la Liberté, Tunis',    '09:00', '15:00', 30],
            ['Nadia',  'Mansouri',  'Cardiologie',       '8 Rue du Lac Biwa, Les Berges du Lac', '10:00', '18:00', 40],
            ['Sami',   'Gharbi',    'Dermatologie',      '3 Rue de Palestine, Tunis',         '09:00', '17:00', 30],
            ['Ines',   'Khelifi',   'Pédiatrie',         '15 Avenue Mohamed V, Tunis',        '08:30', '16:30', 30],
            ['Walid',  'Hamdi',     'Ophtalmologie',     '27 Rue de Rome, Tunis',             '09:00', '16:00', 20],
            ['Rania',  'Belhaj',    'Dentisterie',       '10 Avenue de Carthage, Tunis',      '08:00', '15:00', 60],
        ];

        foreach ($doctorsData as $i => [$first, $last, $specName, $address, $start, $end, $slot]) {
            $doctor = new Doctor();
            $doctor->setFirstName($first)
                ->setLastName($last)
                ->setEmail(strtolower($first . '.' . str_replace(' ', '', $last)) . '@medisecure.com')
                ->setPhone('+216 71 000 0' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT))
                ->setDescription("Dr {$first} {$last}, spécialiste en {$specName}. Consultations sur rendez-vous, dans un cabinet moderne et accueillant.")
                ->setAddress($address)
                ->setConsultationStartTime(\DateTimeImmutable::createFromFormat('H:i', $start))
                ->setConsultationEndTime(\DateTimeImmutable::createFromFormat('H:i', $end))
                ->setSlotDuration($slot)
                ->setSpecialty($specialties[$specName]);
            $manager->persist($doctor);
        }

        // ---------- 4. Tout enregistrer en une fois ----------
        $manager->flush();
    }
}