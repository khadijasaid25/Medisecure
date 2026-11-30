<?php

namespace App\Security;

use App\Entity\MedicalRecord;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class MedicalRecordVoter extends Voter
{
    public const DOWNLOAD = 'RECORD_DOWNLOAD';
    public const DELETE = 'RECORD_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::DOWNLOAD, self::DELETE], true)
            && $subject instanceof MedicalRecord;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        // Seul le propriétaire accède à ses documents (même pas l'admin)
        return $subject->getPatient() === $user;
    }
}