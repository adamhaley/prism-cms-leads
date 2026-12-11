<?php

use PrismCms\Leads\Services\AiLeadClassifier;

return [

    /*
    | The fields the contact form shows, from `name`, `email`, `phone` and `message`. Name and
    | message are required when shown. Email is required, unless the form also shows phone: then
    | an email address or a phone number is.
    */
    'fields' => ['name', 'email', 'message'],

    // Register the form's store route (POST /leads, named `prism-leads.store`).
    'routes' => true,

    // Submissions allowed per visitor: attempts per minute.
    'throttle' => '5,1',

    /*
    | A sentence or two about the business, for the classifier: what it offers and who it serves,
    | so it can tell a real enquiry from spam. Without it the classifier knows only the app name.
    */
    'business' => null,

    'classifier' => [
        // The class that classifies leads: the AI classifier below, or a site's own class
        // implementing PrismCms\Leads\Contracts\ClassifiesLeads.
        'driver' => AiLeadClassifier::class,

        // The AI classifier's provider, from config/ai.php. With no API key for it, leads skip
        // classification and wait for review.
        'provider' => env('PRISM_LEADS_AI_PROVIDER', 'anthropic'),
        'model' => env('PRISM_LEADS_AI_MODEL', 'claude-haiku-5-5'),

        // Answer with a canned classification instead of calling the provider: for previews and
        // demos without an API key.
        'fake' => (bool) env('PRISM_LEADS_FAKE_AI', false),
    ],

    // Where new leads are emailed. Null sends them to Site settings' contact email.
    'notify' => env('PRISM_LEADS_NOTIFY'),

];
