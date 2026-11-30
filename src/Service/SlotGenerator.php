<?php

namespace App\Service;

use App\Entity\Doctor;
use App\Repository\AppointmentRepository;

class SlotGenerator
{
    public function __construct(private AppointmentRepository $appointmentRepository)
    {
    }

    /**
     * Liste des créneaux libres d'un médecin pour un jour donné.
     *
     * @return string[] par exemple ['08:00', '08:30', ...]
     */
    public function getFreeSlots(Doctor $doctor, \DateTimeImmutable $date): array
    {
        $today = new \DateTimeImmutable('today');

        // Pas de réservation dans le passé
        if ($date < $today) {
            return [];
        }

        $taken = $this->appointmentRepository->findTakenStartTimes($doctor, $date);
        $now = new \DateTimeImmutable();

        $current = $date->setTime(
            (int) $doctor->getConsultationStartTime()->format('H'),
            (int) $doctor->getConsultationStartTime()->format('i')
        );
        $end = $date->setTime(
            (int) $doctor->getConsultationEndTime()->format('H'),
            (int) $doctor->getConsultationEndTime()->format('i')
        );
        $step = new \DateInterval('PT' . $doctor->getSlotDuration() . 'M');

        $slots = [];
        while ($current->add($step) <= $end) {
            $label = $current->format('H:i');

            // On saute les créneaux déjà pris et les heures déjà passées aujourd'hui
            if (!in_array($label, $taken, true) && $current > $now) {
                $slots[] = $label;
            }

            $current = $current->add($step);
        }

        return $slots;
    }
}