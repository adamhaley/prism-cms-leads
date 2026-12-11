<?php

declare(strict_types=1);

namespace PrismCms\Leads\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a lead is: classified, then waiting for the owner, then the owner's decision.
 */
enum LeadStatus: string implements HasColor, HasLabel
{
    use TranslatesLabels;

    case PendingClassification = 'pending_classification';
    case PendingReview = 'pending_review';
    case Valid = 'valid';
    case Spam = 'spam';
    case Unanswerable = 'unanswerable';
    case Replied = 'replied';

    public function getColor(): string
    {
        return match ($this) {
            self::PendingClassification => 'info',
            self::PendingReview => 'warning',
            self::Valid, self::Replied => 'success',
            self::Spam, self::Unanswerable => 'gray',
        };
    }

    /** The owner's decision this status records, if it is one. */
    public function decision(): ?LeadClassification
    {
        return match ($this) {
            self::Valid, self::Replied => LeadClassification::Valid,
            self::Spam => LeadClassification::Spam,
            self::Unanswerable => LeadClassification::Unanswerable,
            default => null,
        };
    }
}
