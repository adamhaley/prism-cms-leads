<?php

declare(strict_types=1);

namespace PrismCms\Leads\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * What a lead is: the classifier's call, and the owner's when they review it.
 */
enum LeadClassification: string implements HasColor, HasLabel
{
    use TranslatesLabels;

    case Valid = 'valid';
    case Spam = 'spam';
    case Unanswerable = 'unanswerable';
    case NeedsHuman = 'needs_human';

    public function getColor(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::Spam => 'gray',
            self::Unanswerable => 'warning',
            self::NeedsHuman => 'info',
        };
    }

    /** Whether the owner is emailed a lead the classifier put in this class. */
    public function notifiesOwner(): bool
    {
        return $this === self::Valid || $this === self::NeedsHuman;
    }
}
