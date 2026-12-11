<?php

declare(strict_types=1);

namespace PrismCms\Leads\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Sets up the leads module on a Prism CMS site: publishes the config, adds the lead inbox to the
 * admin panel, lists the package for Laravel Boost and migrates. Safe to run again.
 */
#[AsCommand(name: 'prism:leads-install')]
class InstallCommand extends Command
{
    protected $signature = 'prism:leads-install {--force : Overwrite the config if it already exists}';

    protected $description = 'Install Prism CMS leads: config, lead inbox in the admin and the leads table';

    private const string PackageName = 'adamhaley/prism-cms-leads';

    private const string PluginClass = 'PrismCms\\Leads\\Filament\\PrismLeadsPlugin';

    /** The core's plugin call in the panel provider, which the leads plugin follows. */
    private const string CorePluginCall = '->plugin(PrismCmsPlugin::make())';

    public function handle(Filesystem $files): int
    {
        $config = config_path('prism-leads.php');

        if ($files->exists($config) && ! $this->option('force')) {
            $this->components->twoColumnDetail('config/prism-leads.php', '<fg=gray>kept</>');
        } else {
            $files->copy(__DIR__.'/../../config/prism-leads.php', $config);
            $this->components->twoColumnDetail('config/prism-leads.php', '<fg=green>written</>');
        }

        $this->registerPlugin($files);
        $this->connectBoost($files);
        $this->call('migrate', ['--force' => true]);

        $this->components->info('Prism CMS leads is installed. Put <x-prism-leads::contact-form /> in a view.');
        $this->components->bulletList([
            'Describe the business in config/prism-leads.php (`business`) for the classifier.',
            'Set the classifier provider\'s API key (ANTHROPIC_API_KEY by default).',
            'New leads are emailed to Site settings\' contact email: configure a mailer.',
        ]);

        return self::SUCCESS;
    }

    private function registerPlugin(Filesystem $files): void
    {
        $path = app_path('Providers/Filament/AdminPanelProvider.php');

        if (! $files->exists($path)) {
            $this->components->warn('No admin panel provider found: add PrismLeadsPlugin::make() to your panel.');

            return;
        }

        $contents = $files->get($path);

        if (str_contains($contents, 'PrismLeadsPlugin')) {
            return;
        }

        if (! str_contains($contents, self::CorePluginCall)) {
            $this->components->warn('Add ->plugin(PrismLeadsPlugin::make()) to your panel in '.$path.'.');

            return;
        }

        $contents = str_replace(self::CorePluginCall, self::CorePluginCall."\n            ->plugin(PrismLeadsPlugin::make())", $contents);
        $contents = preg_replace('/^use PrismCms\\\\Filament\\\\PrismCmsPlugin;$/m', "$0\nuse ".str_replace('\\', '\\\\', self::PluginClass).';', $contents, 1);
        $files->put($path, $contents);
        $this->components->twoColumnDetail('app/Providers/Filament/AdminPanelProvider.php', '<fg=green>lead inbox added</>');
    }

    /** On a site with Laravel Boost, lists this package so agents get its guidelines. */
    private function connectBoost(Filesystem $files): void
    {
        $path = base_path('boost.json');

        if (! $files->exists($path)) {
            return;
        }

        $boost = json_decode($files->get($path), true, flags: JSON_THROW_ON_ERROR);
        $packages = $boost['packages'] ?? [];

        if (in_array(self::PackageName, $packages, true)) {
            return;
        }

        $boost['packages'] = [...$packages, self::PackageName];
        $files->put($path, json_encode($boost, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
        $this->components->twoColumnDetail('boost.json', '<fg=green>leads guidelines enabled</>');
    }
}
