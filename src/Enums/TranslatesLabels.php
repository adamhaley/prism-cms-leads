<?php

declare(strict_types=1);

namespace PrismCms\Leads\Enums;

/**
 * Labels for the leads module's enums, from its `prism-leads::enums` translations.
 */
trait TranslatesLabels
{
    public function getLabel(): string
    {
        return trans('prism-leads::enums.'.static::class.'.'.$this->value);
    }
}
