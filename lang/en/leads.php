<?php

return [
    'fields' => [
        'name' => 'Name',
        'email' => 'Email',
        'phone' => 'Phone',
        'message' => 'Message',
    ],
    'form' => [
        'email_or_phone' => '(email or phone)',
        'note' => 'All fields are required.',
        'note_email_or_phone' => 'Name and message are required, plus an email address or a phone number so we can reply.',
        'send' => 'Send',
        'sent' => 'Thank you: your message has been sent. We will be in touch soon.',
        'honeypot' => 'Leave this empty',
    ],
    'validation' => [
        'email_or_phone' => 'Give an email address or a phone number so we can reply.',
    ],
    'mail' => [
        'subject' => 'New enquiry from :name',
        'not_given' => '(not given)',
        'classified' => 'Classifier: :classification (:confidence%). :reason',
        'open' => 'Open in the admin',
    ],
    'admin' => [
        'navigation' => 'Leads',
        'hide_spam' => 'Hide spam',
        'contact' => 'Contact',
        'status' => 'Status',
        'classification' => 'Classifier',
        'confidence' => 'Confidence',
        'reason' => 'Classifier’s reason',
        'decision' => 'Your decision',
        'submitted_at' => 'Received',
        'submission_count' => 'Times sent',
        'form_type' => 'Form',
        'email_mx_valid' => 'Email domain accepts mail',
        'enquiry' => 'Enquiry',
        'review' => 'Review',
        'mark' => 'Mark as',
        'not_classified' => 'Not classified',
        'not_reviewed' => 'Not reviewed',
    ],
];
