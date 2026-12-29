<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Accepted = 'accepted';
    case InProgress = 'in_progress';
    case WaitingProvider = 'waiting_provider';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Submitted => [self::UnderReview, self::Rejected, self::Cancelled],
            self::UnderReview => [self::Accepted, self::Rejected, self::Cancelled],
            self::Accepted => [self::InProgress, self::Cancelled],
            self::InProgress => [self::WaitingProvider, self::Completed, self::Rejected],
            self::WaitingProvider => [self::InProgress, self::Completed, self::Rejected],
            self::Completed, self::Rejected, self::Cancelled => [],
        };
    }

    public function label(): string
    {
        return str($this->value)->replace('_', ' ')->title()->toString();
    }
}
