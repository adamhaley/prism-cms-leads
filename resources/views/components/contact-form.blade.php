{{--
    The contact form: <x-prism-leads::contact-form id="contact" button="Get in touch" />. Shows the
    fields in `prism-leads.fields`, works without JavaScript, and after sending shows a thank-you
    in place of the fields. Give each form on a page its own id.
--}}
@props(['id' => 'contact-form', 'button' => null, 'note' => null])

@php
    $fields = config('prism-leads.fields');
    $either = in_array('email', $fields, true) && in_array('phone', $fields, true);
    $mine = old('form') === $id;
    $formErrors = $mine ? $errors->getBag('prismLeads') : new \Illuminate\Support\MessageBag;
    $value = fn (string $field): ?string => $mine ? old($field) : null;
    $describedBy = fn (string $field): ?string => $formErrors->has($field) ? "{$id}-{$field}-error" : null;
@endphp

@once
    <style>
        /* Defaults at zero specificity: the site's stylesheet wins. */
        :where(.contact-form) { display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-m, 1rem); }
        :where(.contact-form .field) { display: grid; gap: 0.4rem; align-content: start; }
        :where(.contact-form .field-full, .contact-form .form-note, .contact-form .form-sent) { grid-column: 1 / -1; }
        :where(.contact-form input, .contact-form textarea) { font: inherit; width: 100%; padding: 0.8rem 0.9rem; }
        :where(.contact-form textarea) { min-height: 9rem; resize: vertical; }
        :where(.contact-form .field-error) { margin: 0; font-size: var(--step--1, 0.875rem); font-weight: 600; color: var(--highlight, currentColor); }
        :where(.contact-form .form-sent) { margin: 0; font-size: var(--step-1, 1.125rem); }
        @media (max-width: 40rem) { :where(.contact-form) { grid-template-columns: 1fr; } }
    </style>
@endonce

<form id="{{ $id }}" method="post" action="{{ route('prism-leads.store') }}" {{ $attributes->class('contact-form') }}>
    @if (session('prism-leads.sent') === $id)
        <p class="form-sent" role="status">{{ __('prism-leads::leads.form.sent') }}</p>
    @else
        @csrf
        <input type="hidden" name="form" value="{{ $id }}">

        @foreach ($fields as $field)
            <div @class(['field', 'field-full' => ! $either || ! in_array($field, ['email', 'phone'], true)])>
                <label for="{{ $id }}-{{ $field }}">
                    {{ __("prism-leads::leads.fields.{$field}") }}
                    @if ($either && in_array($field, ['email', 'phone'], true))
                        <small>{{ __('prism-leads::leads.form.email_or_phone') }}</small>
                    @endif
                </label>
                @if ($field === 'message')
                    <textarea id="{{ $id }}-message" name="message" maxlength="5000" required
                        @if ($describedBy('message')) aria-invalid="true" aria-describedby="{{ $describedBy('message') }}" @endif>{{ $value('message') }}</textarea>
                @else
                    <input id="{{ $id }}-{{ $field }}" name="{{ $field }}" value="{{ $value($field) }}"
                        type="{{ ['email' => 'email', 'phone' => 'tel'][$field] ?? 'text' }}"
                        autocomplete="{{ ['phone' => 'tel'][$field] ?? $field }}"
                        @required($field === 'name' || ! $either)
                        @if ($describedBy($field)) aria-invalid="true" aria-describedby="{{ $describedBy($field) }}" @endif>
                @endif
                @if ($formErrors->has($field))
                    <p class="field-error" id="{{ $id }}-{{ $field }}-error">{{ $formErrors->first($field) }}</p>
                @endif
            </div>
        @endforeach

        {{-- Honeypot: off-screen for people, filled in by bots. --}}
        <div aria-hidden="true" style="position: absolute; left: -10000px; width: 1px; height: 1px; overflow: hidden;">
            <label for="{{ $id }}-website">{{ __('prism-leads::leads.form.honeypot') }}</label>
            <input id="{{ $id }}-website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <p class="form-note">{{ $note ?? __($either ? 'prism-leads::leads.form.note_email_or_phone' : 'prism-leads::leads.form.note') }}</p>
        <button class="btn" type="submit">{{ $button ?? __('prism-leads::leads.form.send') }}</button>
    @endif
</form>
