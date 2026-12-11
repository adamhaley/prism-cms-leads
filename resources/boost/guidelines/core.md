## Prism CMS leads

The site's contact form and lead inbox come from `adamhaley/prism-cms-leads`.

- **The form:** `<x-prism-leads::contact-form id="…" button="…" />` in a view; give each form on
  a page its own id. Its fields are `fields` in `config/prism-leads.php`. Style it in the site's
  stylesheet through its classes (`contact-form`, `field`, `field-full`, `field-error`,
  `form-note`, `form-sent`) and the theme tokens; its own defaults have zero specificity.
  Publish the view (`vendor:publish --tag=prism-leads-views`) only when the markup must change.
- **Copy:** labels and messages are translations: override them in
  `lang/vendor/prism-leads/en/leads.php`, not in the view.
- **Leads:** stored as `PrismCms\Leads\Models\Lead`, classified by a queued job with
  the classifier in `prism-leads.classifier.driver` (by default a `laravel/ai` agent, provider
  and model in config; a site's own implements `PrismCms\Leads\Contracts\ClassifiesLeads`), emailed to Site settings' contact email unless
  spam, and reviewed in the admin's Leads inbox. Create leads from other sources through
  `PrismCms\Leads\Services\LeadIntake`, never `Lead::create()`.
- **Tests and previews:** `PRISM_LEADS_FAKE_AI=true` answers with a canned classification, so
  no model is called. In tests, fake `PrismCms\Leads\Ai\LeadClassifier`.
