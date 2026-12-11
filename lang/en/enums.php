<?php

use PrismCms\Leads\Enums\LeadClassification;
use PrismCms\Leads\Enums\LeadStatus;

return [
    LeadStatus::class => [
        'pending_classification' => 'Classifying',
        'pending_review' => 'To review',
        'valid' => 'Valid',
        'spam' => 'Spam',
        'unanswerable' => 'Unanswerable',
        'replied' => 'Replied',
    ],
    LeadClassification::class => [
        'valid' => 'Valid',
        'spam' => 'Spam',
        'unanswerable' => 'Unanswerable',
        'needs_human' => 'Needs a human',
    ],
];
