<?php

namespace Modules\Project\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CRM\Models\Company;
use Modules\Project\Enums\DeliveryStatus;
use Modules\Project\Enums\ProjectStatus;
use Modules\Project\Enums\ProjectType;
use Modules\Project\Http\Requests\ProjectRequest;
use Modules\Project\Http\Resources\ProjectDetailResource;
use Modules\Project\Http\Resources\ProjectResource;
use Modules\Project\Models\Project;
use Modules\User\Models\User;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $term = $request->string('search')->toString();
        $type = $request->string('type')->toString();
        $status = $request->string('status')->toString();
        $leadId = $request->integer('lead') ?: null;
        $companyId = $request->integer('company') ?: null;
        $showArchived = $request->boolean('archived');

        $projects = Project::query()
            ->with(['company:id,uuid,name', 'lead:id,name'])
            ->withCount(['milestones', 'tasks'])
            ->search($term)
            ->when($type, fn ($q) => $q->where('project_type', $type))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($leadId, fn ($q) => $q->where('lead_id', $leadId))
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when(! $showArchived, fn ($q) => $q->where('is_active', true))
            ->orderByRaw("CASE WHEN status IN ('completed','cancelled') THEN 1 ELSE 0 END")
            ->orderByRaw("CASE WHEN deadline IS NULL THEN 1 ELSE 0 END")
            ->orderBy('deadline')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('app/projects/Index', [
            'projects' => ProjectResource::collection($projects),
            'filters' => [
                'search' => $term,
                'type' => $type,
                'status' => $status,
                'lead' => $leadId,
                'company' => $companyId,
                'archived' => $showArchived,
            ],
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
            'users' => $this->userOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('app/projects/Create', [
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
            'users' => $this->userOptions(),
            'defaults' => [
                'project_type' => ProjectType::Client->value,
                'status' => ProjectStatus::Planned->value,
                'currency' => 'KES',
                'billable' => false,
                'is_active' => true,
                'lead_id' => $request->user()?->id,
            ],
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;

        // Internal projects don't have a company — force null if type=internal and a company was set
        if ($data['project_type'] === ProjectType::Internal->value) {
            $data['company_id'] = null;
        }

        $project = Project::create($data);

        return redirect()
            ->route('projects.show', $project->uuid)
            ->with('success', 'Project created.');
    }

    public function show(Project $project): Response
    {
        $project->load([
            'company:id,uuid,name',
            'lead:id,name',
            'createdBy:id,name',
            'milestones.tasks:id,uuid,milestone_id,title,status,priority,assignee_id,due_date',
            'tasks.assignee:id,name',
            'timeLogs.user:id,name',
            'timeLogs.task:id,uuid,title',
        ]);

        return Inertia::render('app/projects/Show', [
            'project' => (new ProjectDetailResource($project))->resolve(),
            'options' => $this->options(),
            'users' => $this->userOptions(),
        ]);
    }

    public function edit(Project $project): Response
    {
        return Inertia::render('app/projects/Edit', [
            'project' => (new ProjectResource($project))->resolve(),
            'options' => $this->options(),
            'companies' => $this->companyOptions(),
            'users' => $this->userOptions(),
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $data = $request->validated();

        if ($data['project_type'] === ProjectType::Internal->value) {
            $data['company_id'] = null;
        }

        $project->update($data);

        return redirect()
            ->route('projects.show', $project->uuid)
            ->with('success', 'Project updated.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project removed.');
    }

    public function toggleActive(Project $project): RedirectResponse
    {
        $project->update(['is_active' => ! $project->is_active]);

        return back()->with(
            'success',
            $project->is_active ? 'Project restored.' : 'Project archived.',
        );
    }

    public function updateStatus(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', \Illuminate\Validation\Rule::in(ProjectStatus::values())],
            'delivery_status' => ['nullable', \Illuminate\Validation\Rule::in(DeliveryStatus::values())],
        ]);

        $project->update($validated);

        return back()->with('success', 'Status updated.');
    }

    private function options(): array
    {
        return [
            'project_types' => collect(ProjectType::cases())
                ->map(fn (ProjectType $t) => [
                    'value' => $t->value,
                    'label' => $t->label(),
                    'color' => $t->color(),
                ])->values(),
            'statuses' => collect(ProjectStatus::cases())
                ->map(fn (ProjectStatus $s) => [
                    'value' => $s->value,
                    'label' => $s->label(),
                    'color' => $s->color(),
                    'is_terminal' => $s->isTerminal(),
                ])->values(),
            'delivery_statuses' => collect(DeliveryStatus::cases())
                ->map(fn (DeliveryStatus $s) => [
                    'value' => $s->value,
                    'label' => $s->label(),
                    'color' => $s->color(),
                ])->values(),
        ];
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

    private function userOptions(): array
    {
        return User::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])
            ->values()
            ->all();
    }
}