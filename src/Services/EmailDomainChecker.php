<?php

declare(strict_types=1);

namespace PrismCms\Leads\Services;

use Egulias\EmailValidator\EmailValidator;
use Egulias\EmailValidator\Validation\DNSCheckValidation;
use Egulias\EmailValidator\Validation\MultipleValidationWithAnd;
use Egulias\EmailValidator\Validation\RFCValidation;

class EmailDomainChecker
{
    /**
     * Whether the email's domain has mail servers that accept mail: not whether the mailbox
     * exists. A real enquiry can have a mistyped address, and a bot can use a real provider, so
     * this is one signal for the classifier, never a verdict on its own.
     */
    public function acceptsMail(string $email): bool
    {
        return (new EmailValidator)->isValid($email, new MultipleValidationWithAnd([
            new RFCValidation,
            new DNSCheckValidation,
        ]));
    }
}
