<?php

declare(strict_types=1);

namespace PrismCms\Leads\Tests\Console;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Leads\Console\InstallCommand;
use PrismCms\Leads\Tests\TestCase;

#[CoversClass(InstallCommand::class)]
class InstallCommandTest extends TestCase
{
    private string $site;

    private const string PanelProvider = <<<'PHP'
        <?php

        namespace App\Providers\Filament;

        use Filament\Panel;
        use Filament\PanelProvider;
        use PrismCms\Filament\PrismCmsPlugin;

        class AdminPanelProvider extends PanelProvider
        {
            public function panel(Panel $panel): Panel
            {
                return $panel
                    ->default()
                    ->plugin(PrismCmsPlugin::make())
                    ->pages([]);
            }
        }

        PHP;

    protected function setUp(): void
    {
        parent::setUp();

        // A throwaway app folder, so the command writes its files somewhere disposable.
        $this->site = sys_get_temp_dir().'/prism-leads-install-'.bin2hex(random_bytes(4));
        $files = new Filesystem;
        $files->ensureDirectoryExists($this->site.'/app/Providers/Filament');
        $files->ensureDirectoryExists($this->site.'/config');
        $files->put($this->site.'/app/Providers/Filament/AdminPanelProvider.php', self::PanelProvider);
        $files->put($this->site.'/boost.json', '{"packages": ["adamhaley/prism-cms-core"]}');

        $this->app->setBasePath($this->site);
        $this->app->useAppPath($this->site.'/app');
        $this->app->useConfigPath($this->site.'/config');
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->site);

        parent::tearDown();
    }

    #[Test]
    public function it_publishes_the_config(): void
    {
        $this->artisan('prism:leads-install')->assertSuccessful();

        $this->assertFileExists($this->site.'/config/prism-leads.php');
    }

    #[Test]
    public function it_adds_the_lead_inbox_to_the_admin_panel_once(): void
    {
        $this->artisan('prism:leads-install')->assertSuccessful();
        $this->artisan('prism:leads-install')->assertSuccessful();

        $provider = file_get_contents($this->site.'/app/Providers/Filament/AdminPanelProvider.php');

        $this->assertSame(
            [1, 1],
            [substr_count($provider, "use PrismCms\\Leads\\Filament\\PrismLeadsPlugin;\n"), substr_count($provider, '->plugin(PrismLeadsPlugin::make())')],
        );
    }

    #[Test]
    public function it_lists_the_package_for_boost(): void
    {
        $this->artisan('prism:leads-install')->assertSuccessful();

        $this->assertSame(
            ['adamhaley/prism-cms-core', 'adamhaley/prism-cms-leads'],
            json_decode(file_get_contents($this->site.'/boost.json'), true)['packages'],
        );
    }
}
