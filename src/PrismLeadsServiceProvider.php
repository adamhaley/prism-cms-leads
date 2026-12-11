<?php

declare(strict_types=1);

namespace PrismCms\Leads;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use PrismCms\Leads\Ai\LeadClassifier;
use PrismCms\Leads\Console\InstallCommand;
use PrismCms\Leads\Contracts\ClassifiesLeads;

class PrismLeadsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/prism-leads.php', 'prism-leads');
        $this->app->bind(ClassifiesLeads::class, fn ($app): ClassifiesLeads => $app->make(config('prism-leads.classifier.driver')));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/prism-leads.php' => config_path('prism-leads.php')], 'prism-leads-config');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'prism-leads');
        // <x-prism-leads::contact-form />. A site overrides the markup with its own copy in
        // resources/views/vendor/prism-leads, which `vendor:publish --tag=prism-leads-views` makes.
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'prism-leads');
        Blade::anonymousComponentNamespace('prism-leads::components', 'prism-leads');
        $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/prism-leads')], 'prism-leads-views');

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
        }

        if (config('prism-leads.routes')) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if (config('prism-leads.classifier.fake')) {
            LeadClassifier::fake(fn (): array => [
                'classification' => 'valid',
                'confidence' => 90,
                'reason' => 'A canned classification: the classifier is faked (PRISM_LEADS_FAKE_AI), so no AI was asked.',
            ]);
        }
    }
}
