<?php

declare(strict_types=1);

namespace PrismCms\Leads\Tests\View;

use PHPUnit\Framework\Attributes\Test;
use PrismCms\Leads\Tests\TestCase;

class ContactFormOverrideTest extends TestCase
{
    #[Test]
    public function a_site_can_override_the_forms_markup(): void
    {
        $this->get('/form-page')->assertSee('class="site-own-form"', escape: false);
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // The site's views folder, holding its own copy of the form in vendor/prism-leads.
        $app['config']->set('view.paths', [__DIR__.'/../Fixtures/override-views', __DIR__.'/../Fixtures/views']);
    }

    protected function defineRoutes($router): void
    {
        $router->get('form-page', fn () => view('form-page'))->middleware('web');
    }
}
