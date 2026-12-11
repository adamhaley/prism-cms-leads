<?php

declare(strict_types=1);

namespace PrismCms\Leads\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use PrismCms\Leads\Filament\Resources\Leads\LeadResource;

/**
 * Adds the lead inbox to a Filament panel: `$panel->plugin(PrismLeadsPlugin::make())`.
 */
class PrismLeadsPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'prism-cms-leads';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([LeadResource::class]);
    }

    public function boot(Panel $panel): void {}
}
