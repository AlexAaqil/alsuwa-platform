<?php

namespace Modules\Project\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Project\Http\Requests\MilestoneRequest;
use Modules\Project\Http\Resources\MilestoneResource;
use Modules\Project\Models\Project;
use Modules\Project\Models\ProjectMilestone;

class MilestoneController extends Controller
{
    public function create(Project $project): Response
    {
        return Inertia::render('app/projects/milestones/Create', [
            'project' => [
                'id' => $project->id,
                'uuid' => $project->uuid,
                'name' => $project->name,
            ],
        ]);
    }

    public function store(MilestoneRequest $request, Project $project): RedirectResponse
    {
        $project->milestones()->create($request->validated());

        return redirect()
            ->route('projects.show', $project->uuid)
            ->with('success', 'Milestone added.');
    }

    public function edit(Project $project, ProjectMilestone $milestone): Response
    {
        abort_if($milestone->project_id !== $project->id, 404);

        return Inertia::render('app/projects/milestones/Edit', [
            'project' => [
                'id' => $project->id,
                'uuid' => $project->uuid,
                'name' => $project->name,
            ],
            'milestone' => (new MilestoneResource($milestone))->resolve(),
        ]);
    }

    public function update(MilestoneRequest $request, Project $project, ProjectMilestone $milestone): RedirectResponse
    {
        abort_if($milestone->project_id !== $project->id, 404);

        $milestone->update($request->validated());

        return redirect()
            ->route('projects.show', $project->uuid)
            ->with('success', 'Milestone updated.');
    }

    public function destroy(Project $project, ProjectMilestone $milestone): RedirectResponse
    {
        abort_if($milestone->project_id !== $project->id, 404);

        $milestone->delete();

        return redirect()
            ->route('projects.show', $project->uuid)
            ->with('success', 'Milestone removed.');
    }

    public function toggleComplete(Project $project, ProjectMilestone $milestone): RedirectResponse
    {
        abort_if($milestone->project_id !== $project->id, 404);

        $milestone->update(['is_completed' => ! $milestone->is_completed]);

        return back()->with(
            'success',
            $milestone->is_completed ? 'Milestone completed.' : 'Milestone reopened.',
        );
    }
}