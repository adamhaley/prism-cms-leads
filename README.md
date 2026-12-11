# Prism CMS leads

The contact form for Prism CMS sites: a form that works without JavaScript, spam filtering, AI
classification of each enquiry, an email to the owner for each real one, and a lead inbox in
the admin. Requires [`adamhaley/prism-cms-core`](https://github.com/adamhaley/prism-cms-core).

## Install

```bash
composer require adamhaley/prism-cms-leads
php artisan prism:leads-install
```

`prism:leads-install` publishes `config/prism-leads.php`, adds the lead inbox to the admin panel
(`PrismLeadsPlugin`, next to `PrismCmsPlugin`), lists the package in `boost.json` on a site with
Laravel Boost, and migrates the `leads` table. It's safe to run again; `--force` rewrites the
config.

Then put the form in a view:

```blade
<x-prism-leads::contact-form id="contact" button="Get in touch" />
```

Give each form on a page its own `id`: after sending, the visitor returns to that form, and
only that form shows the thank-you or the errors. `note` replaces the line above the button.

## Configure

In `config/prism-leads.php`:

| Key | Default | |
|---|---|---|
| `fields` | `name`, `email`, `message` | The form's fields, from `name`, `email`, `phone` and `message`. Name and message are required. With both `email` and `phone`, either one will do. |
| `business` | `null` | A sentence or two about the business, so the classifier can tell a real enquiry from spam. |
| `classifier.driver` | `AiLeadClassifier` | The class that classifies leads: see [Your own classifier](#your-own-classifier). |
| `classifier.provider` | `anthropic` | The AI classifier's provider, from `config/ai.php` (`PRISM_LEADS_AI_PROVIDER`). |
| `classifier.model` | `claude-haiku-5-5` | `PRISM_LEADS_AI_MODEL`. |
| `classifier.fake` | `false` | `PRISM_LEADS_FAKE_AI`: answer with a canned classification, for previews without an API key. |
| `notify` | `null` | `PRISM_LEADS_NOTIFY`: where new leads are emailed. Null uses Site settings' contact email. |
| `throttle` | `5,1` | Submissions per visitor: attempts per minute. |
| `routes` | `true` | Register the store route (`POST /leads`, `prism-leads.store`). |

Labels and messages are translations: override them in `lang/vendor/prism-leads/en/leads.php`.

## How a lead is handled

1. The form posts to `/leads`. A hidden honeypot field turns away bots that fill every field,
   and the route is rate limited. The same enquiry sent twice is counted once.
2. A queued job checks that the email's domain accepts mail, then asks the classifier (a
   [`laravel/ai`](https://github.com/laravel/ai) agent) whether the enquiry is valid, spam,
   unanswerable or needs a human, with a confidence and a reason. It shows the classifier up to
   eight of the owner's past decisions as examples, so it learns what this business counts as a
   real enquiry.
3. Valid and needs-a-human leads are emailed to the owner, with replies going to the sender.
   Spam and unanswerable ones wait in the inbox.
4. In the admin's Leads inbox (spam hidden by default) the owner marks each lead valid,
   replied, unanswerable or spam. Those decisions are the classifier's examples.

Without an API key for the provider, leads skip classification and are emailed for review, so
the form works before the site has a key. A classification that keeps failing does the same.

Classification runs on the queue: run a worker, or use the `sync` connection to classify while
the visitor waits.

### Your own classifier

The AI classifier is the default driver. To classify with something else (a dedicated
classifier service, say), implement `PrismCms\Leads\Contracts\ClassifiesLeads` and name the
class in `classifier.driver`:

```php
use PrismCms\Leads\Contracts\ClassifiesLeads;
use PrismCms\Leads\Models\Lead;
use PrismCms\Leads\Services\LeadVerdict;

class MyClassifier implements ClassifiesLeads
{
    public function isAvailable(): bool
    {
        return filled(config('services.my_classifier.key'));
    }

    public function classify(Lead $lead): LeadVerdict
    {
        // $lead->email_mx_valid is already checked.
    }
}
```

The job does the rest the same way for every driver: the email domain check before, and
saving the verdict and emailing the owner after.

### Other sources

Create leads from other sources (a chatbot hand-off, a phone webhook) through the intake
service, so they get the same duplicate check, classification and email:

```php
use PrismCms\Leads\Services\LeadIntake;
use PrismCms\Leads\Services\LeadIntakeData;

app(LeadIntake::class)->record('chatbot', null, new LeadIntakeData(name: $name, email: $email, message: $message));
```

## Styling

The form uses the classes `contact-form`, `field`, `field-full`, `field-error`, `form-note`,
`form-sent` and `btn`, and its own small default styles have zero specificity (`:where()`), so
the site's stylesheet wins. Style it with the theme tokens.

To change the markup itself, publish the view and edit the copy:

```bash
php artisan vendor:publish --tag=prism-leads-views
```

The copy in `resources/views/vendor/prism-leads/components/contact-form.blade.php` then
replaces the package's. It no longer receives the package's markup fixes, so publish only when
styling can't do the job.

## Testing

In a site's tests, fake the classifier:

```php
use PrismCms\Leads\Ai\LeadClassifier;

LeadClassifier::fake([['classification' => 'valid', 'confidence' => 90, 'reason' => 'A real enquiry.']]);
```

The package's own suite needs MySQL (see `phpunit.xml.dist`): `composer test`.

## Licence

MIT.
