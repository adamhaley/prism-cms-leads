<?php

declare(strict_types=1);

namespace PrismCms\Leads\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\AiServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\Concerns\WithLaravelMigrations;
use Orchestra\Testbench\TestCase as Orchestra;
use PrismCms\Leads\PrismLeadsServiceProvider;
use PrismCms\Leads\Tests\Fixtures\AdminPanelProvider;
use PrismCms\Leads\Tests\Fixtures\User;
use PrismCms\PrismCmsServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;
    use WithLaravelMigrations;

    protected function getPackageProviders($app): array
    {
        return [
            ActionsServiceProvider::class,
            AiServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            LivewireServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            PrismCmsServiceProvider::class,
            PrismLeadsServiceProvider::class,
            AdminPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('view.paths', [__DIR__.'/Fixtures/views']);
        // No real provider is ever called: tests fake the classifier, or leave it without a key.
        $app['config']->set('ai.providers.anthropic.key', null);
    }

    /** Gives the classifier's provider a key, so leads are classified. */
    protected function withClassifierKey(): void
    {
        config()->set('ai.providers.anthropic.key', 'test-key');
    }
}
