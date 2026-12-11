<?php

declare(strict_types=1);

namespace PrismCms\Leads\Tests\View;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\Test;
use PrismCms\Leads\Tests\TestCase;

class ContactFormTest extends TestCase
{
    #[Test]
    public function it_shows_the_configured_fields(): void
    {
        config()->set('prism-leads.fields', ['name', 'email', 'phone', 'message']);

        $this->get('/form-page')
            ->assertSee('name="phone"', escape: false)
            ->assertSee(__('prism-leads::leads.form.note_email_or_phone'));
    }

    #[Test]
    public function it_leaves_out_fields_that_are_not_configured(): void
    {
        $this->get('/form-page')->assertDontSee('name="phone"', escape: false);
    }

    #[Test]
    public function it_shows_the_thank_you_only_in_the_form_that_was_sent(): void
    {
        $page = $this->withSession(['prism-leads.sent' => 'contact'])->get('/form-page');

        $page->assertSeeInOrder(['id="home-form"', 'name="message"', 'id="contact"', __('prism-leads::leads.form.sent')], escape: false);
    }

    #[Test]
    public function it_shows_errors_only_in_the_form_that_was_sent(): void
    {
        $errors = (new ViewErrorBag)->put('prismLeads', new MessageBag(['message' => 'The message field is required.']));

        $page = $this->withSession(['errors' => $errors, '_old_input' => ['form' => 'contact']])->get('/form-page');

        $page->assertSee('id="contact-message-error"', escape: false)->assertDontSee('id="home-form-message-error"', escape: false);
    }

    protected function defineRoutes($router): void
    {
        $router->get('form-page', fn () => view('form-page'))->middleware('web');
    }
}
