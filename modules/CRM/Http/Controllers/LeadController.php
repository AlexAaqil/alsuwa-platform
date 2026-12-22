<?php

namespace Modules\CRM\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CRM\Enums\LeadSource;
use Modules\CRM\Enums\LeadStage;
use Modules\CRM\Http\Requests\LeadRequest;
use Modules\CRM\Http\Resources\LeadResource;
use Modules\CRM\Models\Company;
use Modules\CRM\Models\Lead;

class LeadController extends Controller
{
    public function index(Request $request): Response
    {
        $term = $request->string('search')->toString();
        $stage = $request->string('stage')->toString();
        $source = $request->string('source')->toString();
        $ownerId = $request->integer('owner') ?: null;

        $leads = Lead::query()
            ->with(['company:id,uuid,name', 'owner:id,name'])
            ->search($term)
            ->when($stage, fn ($q) => $q->where('pipeline_stage', $stage))
            ->when($source, fn ($q) => $q->where('source', $source))
            ->when($ownerId, fn ($q) => $q->where('owner_id', $ownerId))
            ->orderByRaw("CASE WHEN pipeline_stage IN ('customer','lost') THEN 1 ELSE 0 END")
            ->orderByDesc('updated_at')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('app/crm/leads/Index', [
            'leads' => LeadResource::collection($leads),
            'filters' => [
                'search' => $term,
                'stage' => $stage,
                'source' => $source,
                'owner' => $ownerId,
            ],
            'options' => $this->options(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('app/crm/leads/Create', [
            'options' => $this->options(),
            'users' => $this->userOptions(),
            'defaults' => [
                'pipeline_stage' => LeadStage::Lead->value,
                'source' => LeadSource::Other->value,
                'currency' => 'KES',
                'is_active' => true,
                'owner_id' => $request->user()?->id,
            ],
        ]);
    }

    public function store(LeadRequest $request): RedirectResponse
    {
        $lead = Lead::create($this->payload($request));

        return redirect()
            ->route('crm.leads.show', $lead->uuid)
            ->with('success', 'Lead created.');
    }

    public function show(Lead $lead): Response
    {
        $lead->load(['company:id,uuid,name', 'owner:id,name']);

        return Inertia::render('app/crm/leads/Show', [
            'lead' => [
                'id' => $lead->id,
                'uuid' => $lead->uuid,
                'first_name' => $lead->first_name,
                'last_name' => $lead->last_name,
                'full_name' => $lead->fullName(),
                'email' => $lead->email,
                'phone' => $lead->phone,
                'mobile' => $lead->mobile,
                'position' => $lead->position,
                'company_name' => $lead->company_name,
                'pipeline_stage' => $lead->pipeline_stage->value,
                'pipeline_stage_label' => $lead->pipeline_stage->label(),
                'pipeline_stage_color' => $lead->pipeline_stage->color(),
                'source' => $lead->source->value,
                'source_label' => $lead->source->label(),
                'estimated_value' => $lead->estimated_value,
                'currency' => $lead->currency,
                'notes' => $lead->notes,
                'lost_reason' => $lead->lost_reason,
                'is_active' => $lead->is_active,
                'is_terminal' => $lead->isTerminal(),
                'created_at' => $lead->created_at?->toIso8601String(),
                'owner' => $lead->owner ? [
                    'id' => $lead->owner->id,
                    'name' => $lead->owner->name,
                ] : null,
                'company' => $lead->company ? [
                    'id' => $lead->company->id,
                    'uuid' => $lead->company->uuid,
                    'name' => $lead->company->name,
                ] : null,
            ],
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
        ]);
    }

    public function edit(Lead $lead): Response
    {
        return Inertia::render('app/crm/leads/Edit', [
            'lead' => [
                'id' => $lead->id,
                'uuid' => $lead->uuid,
                'first_name' => $lead->first_name,
                'last_name' => $lead->last_name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'mobile' => $lead->mobile,
                'position' => $lead->position,
                'company_name' => $lead->company_name,
                'company_id' => $lead->company_id,
                'source' => $lead->source->value,
                'estimated_value' => $lead->estimated_value !== null ? (float) $lead->estimated_value : null,
                'currency' => $lead->currency,
                'notes' => $lead->notes,
                'owner_id' => $lead->owner_id,
                'is_active' => $lead->is_active,
                'is_terminal' => $lead->isTerminal(),
            ],
            'options' => $this->options(),
            'users' => $this->userOptions(),
        ]);
    }

    public function update(LeadRequest $request, Lead $lead): RedirectResponse
    {
        if ($lead->isTerminal()) {
            return back()->with('error', 'Cannot edit a closed lead.');
        }

        $lead->update($this->payload($request, isUpdate: true));

        return redirect()
            ->route('crm.leads.show', $lead->uuid)
            ->with('success', 'Lead updated.');
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $lead->delete();

        return redirect()
            ->route('crm.leads.index')
            ->with('success', 'Lead removed.');
    }

    public function updateStage(Request $request, Lead $lead): RedirectResponse
    {
        if ($lead->isTerminal()) {
            return back()->with('error', 'This lead is closed. Reopen it first.');
        }

        $validated = $request->validate([
            'stage' => ['required', Rule::in(LeadStage::activeValues())],
        ]);

        $lead->update(['pipeline_stage' => $validated['stage']]);

        return back()->with('success', 'Stage updated.');
    }

    public function win(Request $request, Lead $lead): RedirectResponse
    {
        if ($lead->isTerminal()) {
            return back()->with('error', 'This lead is already closed.');
        }

        $validated = $request->validate([
            'company_mode' => ['required', 'in:existing,new'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'company_name' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['company_mode'] === 'existing' && empty($validated['company_id'])) {
            return back()->withErrors(['company_id' => 'Pick a company.'])->withInput();
        }

        if ($validated['company_mode'] === 'new') {
            if (empty($validated['company_name'])) {
                return back()->withErrors(['company_name' => 'Enter a company name.'])->withInput();
            }

            // Check for a duplicate before creating
            $normalized = Company::normalizeName($validated['company_name']);
            $existing = Company::where('name_normalized', $normalized)->first();

            if ($existing) {
                return back()
                    ->withErrors([
                        'company_name' => "A company named \"{$existing->name}\" already exists. "
                            . "Choose 'Link to an existing company' and pick it instead.",
                    ])
                    ->withInput();
            }

            $companyId = Company::create([
                'name' => $validated['company_name'],
                'email' => $lead->email,
                'phone' => $lead->phone,
                'created_by' => $request->user()?->id,
            ])->id;
        } else {
            $companyId = $validated['company_id'];
        }

        $lead->update([
            'company_id' => $companyId,
            'pipeline_stage' => LeadStage::Customer,
        ]);

        return redirect()
            ->route('crm.leads.show', $lead->uuid)
            ->with('success', 'Lead won and converted to a client.');
    }

    public function lose(Request $request, Lead $lead): RedirectResponse
    {
        if ($lead->isTerminal()) {
            return back()->with('error', 'This lead is already closed.');
        }

        $validated = $request->validate([
            'lost_reason' => ['required', 'string', 'max:500'],
        ]);

        $lead->update([
            'pipeline_stage' => LeadStage::Lost,
            'lost_reason' => $validated['lost_reason'],
        ]);

        return redirect()
            ->route('crm.leads.show', $lead->uuid)
            ->with('success', 'Lead marked as lost.');
    }

    public function reopen(Lead $lead): RedirectResponse
    {
        if (! $lead->isTerminal()) {
            return back()->with('error', 'This lead is already open.');
        }

        $lead->update([
            'pipeline_stage' => LeadStage::Qualified,
            'lost_reason' => null,
        ]);

        return back()->with('success', 'Lead reopened.');
    }

    private function options(): array
    {
        return [
            'stages' => collect(LeadStage::cases())
                ->map(fn (LeadStage $s) => [
                    'value' => $s->value,
                    'label' => $s->label(),
                    'color' => $s->color(),
                    'is_terminal' => $s->isTerminal(),
                ])->values(),
            'active_stages' => collect(LeadStage::cases())
                ->filter(fn (LeadStage $s) => $s->isActive())
                ->map(fn (LeadStage $s) => [
                    'value' => $s->value,
                    'label' => $s->label(),
                    'color' => $s->color(),
                ])->values(),
            'sources' => collect(LeadSource::cases())
                ->map(fn (LeadSource $s) => [
                    'value' => $s->value,
                    'label' => $s->label(),
                ])->values(),
        ];
    }

    private function userOptions(): array
    {
        return \App\Models\User::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])
            ->values()
            ->all();
    }

    private function companyOptions(): array
    {
        return Company::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'uuid', 'name'])
            ->map(fn (Company $c) => [
                'id' => $c->id,
                'uuid' => $c->uuid,
                'name' => $c->name,
            ])
            ->values()
            ->all();
    }

    private function payload(LeadRequest $request, bool $isUpdate = false): array
    {
        $data = $request->validated();

        if ($isUpdate) {
            // pipeline_stage is prohibited on update; just ensure it's not in the payload
            unset($data['pipeline_stage']);
        }

        // company_id/company_name relationship: if company_id set, clear company_name
        if (! empty($data['company_id'] ?? null)) {
            $data['company_name'] = null;
        }

        return $data;
    }
}