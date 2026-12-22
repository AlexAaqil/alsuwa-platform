<?php

namespace Modules\CRM\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CRM\Http\Requests\ContactRequest;
use Modules\CRM\Http\Resources\ContactResource;
use Modules\CRM\Models\Company;
use Modules\CRM\Models\Contact;

class ContactController extends Controller
{
    public function index(Request $request): Response
    {
        $term = $request->string('search')->toString();
        $companyId = $request->integer('company') ?: null;

        $contacts = Contact::query()
            ->with('company:id,uuid,name')
            ->search($term)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->orderByDesc('is_primary')
            ->orderBy('first_name')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('app/crm/contacts/Index', [
            'contacts' => ContactResource::collection($contacts),
            'filters' => ['search' => $term, 'company' => $companyId],
            'companies' => $this->companyOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('app/crm/contacts/Create', [
            'companies' => $this->companyOptions(),
            'defaults' => [
                'company_id' => $request->integer('company') ?: null,
                'is_primary' => false,
            ],
        ]);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        $contact = Contact::create($request->validated());

        return redirect()
            ->route('crm.contacts.index')
            ->with('success', 'Contact added.');
    }

    public function edit(Contact $contact): Response
    {
        return Inertia::render('app/crm/contacts/Edit', [
            'contact' => [
                'id' => $contact->id,
                'uuid' => $contact->uuid,
                'company_id' => $contact->company_id,
                'first_name' => $contact->first_name,
                'last_name' => $contact->last_name,
                'email' => $contact->email,
                'phone' => $contact->phone,
                'mobile' => $contact->mobile,
                'position' => $contact->position,
                'is_primary' => $contact->is_primary,
            ],
            'companies' => $this->companyOptions(),
        ]);
    }

    public function update(ContactRequest $request, Contact $contact): RedirectResponse
    {
        $contact->update($request->validated());

        return redirect()
            ->route('crm.contacts.index')
            ->with('success', 'Contact updated.');
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $contact->delete();

        return redirect()
            ->route('crm.contacts.index')
            ->with('success', 'Contact removed.');
    }

    public function setPrimary(Contact $contact): RedirectResponse
    {
        $contact->update(['is_primary' => true]);

        return back()->with('success', 'Primary contact updated.');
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
}