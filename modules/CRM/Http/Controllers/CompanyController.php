<?php

namespace Modules\CRM\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CRM\Http\Requests\CompanyRequest;
use Modules\CRM\Http\Resources\CompanyResource;
use Modules\CRM\Models\Company;

class CompanyController extends Controller
{
    public function index(Request $request): Response
    {
        $term = $request->string('search')->toString();

        $companies = Company::query()
            ->withCount('contacts')
            ->search($term)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('app/crm/companies/Index', [
            'companies' => CompanyResource::collection($companies),
            'filters' => ['search' => $term],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('app/crm/companies/Create', [
            'defaults' => [
                'is_active' => true,
            ],
        ]);
    }

    public function store(CompanyRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;

        $company = Company::create($data);

        return redirect()
            ->route('crm.companies.edit', $company)
            ->with('success', 'Company created. Add contacts below.');
    }

    public function show(Company $company): Response
    {
        $company->load(['contacts' => function ($q) {
            $q->orderByDesc('is_primary')->orderBy('first_name');
        }]);

        return Inertia::render('app/crm/companies/Show', [
            'company' => [
                'id' => $company->id,
                'uuid' => $company->uuid,
                'name' => $company->name,
                'industry' => $company->industry,
                'website' => $company->website,
                'phone' => $company->phone,
                'email' => $company->email,
                'address' => $company->address,
                'city' => $company->city,
                'country' => $company->country,
                'notes' => $company->notes,
                'is_active' => $company->is_active,
                'created_at' => $company->created_at?->toIso8601String(),
                'contacts' => $company->contacts->map(fn ($contact) => [
                    'id' => $contact->id,
                    'uuid' => $contact->uuid,
                    'first_name' => $contact->first_name,
                    'last_name' => $contact->last_name,
                    'full_name' => $contact->fullName(),
                    'email' => $contact->email,
                    'phone' => $contact->phone,
                    'mobile' => $contact->mobile,
                    'position' => $contact->position,
                    'is_primary' => $contact->is_primary,
                ]),
            ],
        ]);
    }

    public function edit(Company $company): Response
    {
        return Inertia::render('app/crm/companies/Edit', [
            'company' => [
                'id' => $company->id,
                'uuid' => $company->uuid,
                'name' => $company->name,
                'industry' => $company->industry,
                'website' => $company->website,
                'phone' => $company->phone,
                'email' => $company->email,
                'address' => $company->address,
                'city' => $company->city,
                'country' => $company->country,
                'notes' => $company->notes,
                'is_active' => $company->is_active,
            ],
        ]);
    }

    public function update(CompanyRequest $request, Company $company): RedirectResponse
    {
        $company->update($request->validated());

        return redirect()
            ->route('crm.companies.show', $company)
            ->with('success', 'Company updated.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        $company->delete();

        return redirect()
            ->route('crm.companies.index')
            ->with('success', 'Company removed.');
    }

    public function toggleActive(Company $company): RedirectResponse
    {
        $company->update(['is_active' => ! $company->is_active]);

        return back()->with(
            'success',
            $company->is_active ? 'Company activated.' : 'Company deactivated.'
        );
    }
}