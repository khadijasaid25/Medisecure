<?php

namespace App\Security;

use App\Entity\Appointment;
use App\Entity\User;
use App\Enum\AppointmentStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class AppointmentVoter extends Voter
{
    public const VIEW = 'APPOINTMENT_VIEW';
    public const CANCEL = 'APPOINTMENT_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::CANCEL], true)
            && $subject instanceof Appointment;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var Appointment $appointment */
        $appointment = $subject;

        // L'admin peut tout voir ; seul le propriétaire peut annuler comme patient
        $isOwner = $appointment->getPatient() === $user;

        return match ($attribute) {
            self::VIEW => $isOwner || in_array('ROLE_ADMIN', $user->getRoles(), true),
            self::CANCEL => $isOwner && $this->isCancellable($appointment),
            default => false,
        };
    }

    private function isCancellable(Appointment $appointment): bool
    {
        $activeStatus = in_array(
            $appointment->getStatus(),
            [AppointmentStatus::PENDING, AppointmentStatus::CONFIRMED],
            true
        );

        $today = new \DateTimeImmutable('today');

        return $activeStatus && $appointment->getAppointmentDate() >= $today;
    }
}