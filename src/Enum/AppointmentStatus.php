<?php

namespace App\Enum;

enum AppointmentStatus: string
{
    case PENDING   = 'pending';
    case CONFIRMED = 'confirmed';
    case CANCELLED = 'cancelled';
    case COMPLETED = 'completed';
    case REFUSED   = 'refused';

    public function label(): string
    {
        return match ($this) {
            self::PENDING   => 'En attente',
            self::CONFIRMED => 'Confirmé',
            self::CANCELLED => 'Annulé',
            self::COMPLETED => 'Terminé',
            self::REFUSED   => 'Refusé',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::PENDING   => 'warning',
            self::CONFIRMED => 'success',
            self::CANCELLED => 'secondary',
            self::COMPLETED => 'primary',
            self::REFUSED   => 'danger',
        };
    }
}