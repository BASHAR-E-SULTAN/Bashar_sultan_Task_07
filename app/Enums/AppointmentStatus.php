<?php

namespace App\Enums;

/**
 * Appointment lifecycle statuses and the allowed transitions between them
 * (see ANALYSIS.md section 6).
 */
enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Arrived = 'arrived';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    /** Statuses that hold the doctor's time slot (must match the generated column in the migration). */
    public static function activeValues(): array
    {
        return [
            self::Pending->value,
            self::Confirmed->value,
            self::Arrived->value,
            self::Completed->value,
        ];
    }

    /** Statuses that can still change. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled, self::NoShow],
            self::Confirmed => [self::Arrived, self::Cancelled, self::NoShow],
            self::Arrived => [self::Completed],
            self::Completed, self::Cancelled, self::NoShow => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isActive(): bool
    {
        return in_array($this->value, self::activeValues(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}
