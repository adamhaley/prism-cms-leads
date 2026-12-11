<?php

declare(strict_types=1);

namespace PrismCms\Leads\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use PrismCms\Leads\Http\Requests\StoreLeadRequest;
use PrismCms\Leads\Services\LeadIntake;
use PrismCms\Leads\Services\LeadIntakeData;

class StoreLeadController
{
    public function __invoke(StoreLeadRequest $request, LeadIntake $intake): JsonResponse|RedirectResponse
    {
        $form = $request->string('form')->toString();
        $validated = $request->validated();
        $value = fn (string $field): ?string => filled($validated[$field] ?? null) ? trim($validated[$field]) : null;

        $intake->record('website_form', $form, new LeadIntakeData(
            name: $value('name'),
            email: $value('email'),
            phone: $value('phone'),
            message: $value('message'),
            rawPayload: ['page' => $request->headers->get('referer')],
        ));

        $sent = __('prism-leads::leads.form.sent');

        if ($request->wantsJson()) {
            return response()->json(['message' => $sent], 201);
        }

        return redirect()->to(url()->previous().'#'.$form)->with('prism-leads.sent', $form);
    }
}
