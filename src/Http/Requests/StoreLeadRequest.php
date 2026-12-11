<?php

declare(strict_types=1);

namespace PrismCms\Leads\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A contact form submission: the fields in `prism-leads.fields`, the form's id and a honeypot.
 */
class StoreLeadRequest extends FormRequest
{
    /** Errors go to their own bag, so they don't show in the site's other forms. */
    protected $errorBag = 'prismLeads';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $fields = config('prism-leads.fields');
        $either = in_array('email', $fields, true) && in_array('phone', $fields, true);

        return array_intersect_key([
            'name' => ['required', 'string', 'max:255'],
            'email' => [$either ? 'required_without:phone' : 'required', 'nullable', 'string', 'email', 'max:255'],
            // With both shown, a missing pair is reported once, under email.
            'phone' => [$either ? 'nullable' : 'required', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:5000'],
        ], array_flip($fields)) + [
            'form' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z][\w-]*$/'],
            // Hidden from people; a bot that fills every field fails here.
            'website' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required_without' => __('prism-leads::leads.validation.email_or_phone'),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return __('prism-leads::leads.fields');
    }

    /** Back to the form that was sent, not the top of the page. */
    protected function getRedirectUrl(): string
    {
        return parent::getRedirectUrl().'#'.$this->string('form');
    }
}
