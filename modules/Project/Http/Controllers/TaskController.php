<?php

namespace Modules\Project\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Project\Http\Requests\TaskRequest;
use Modules\Project\Http\Resources\TaskResource;
use Modules\Project\Models\Project;
use Modules\Project\Models\ProjectTask;
use Modules\User\Models\User;

class TaskController extends Controller
{
    public function create(Project $project): Response
    {
        return Inertia::render('app/projects/tasks/Create', [
            'project' => [
                'id' => $project->id,
                'uuid' => $project->uuid,
                'name' => $project->name,
            ],
            'milestones' => $project->milestones()
                ->get(['id', 'uuid', 'name'])
                ->map(fn ($m) => ['id' => $m->id, 'uuid' => $m->uuid, 'name' => $m->name])
                ->all(),
            'users' => $this->userOptions(),
            'defaults' => [
                'status' => 'todo',
                'priority' => 'medium',
            ],
        ]);
    }

    public function store(TaskRequest $request, Project $project): RedirectResponse
    {
        $project->tasks()->create($request->validated());

        return redirect()
            ->route('projects.show', $project->uuid)
            ->with('success', 'Task added.');
    }

    public function edit(Project $project, ProjectTask $task): Response
    {
        abort_if($task->project_id !== $project->id, 404);

        return Inertia::render('app/projects/tasks/Edit', [
            'project' => [
                'id' => $project->id,
                'uuid' => $project->uuid,
                'name' => $project->name,
            ],
            'task' => (new TaskResource($task))->resolve(),
            'milestones' => $project->milestones()
                ->get(['id', 'uuid', 'name'])
                ->map(fn ($m) => ['id' => $m->id, 'uuid' => $m->uuid, 'name' => $m->name])
                ->all(),
            'users' => $this->userOptions(),
        ]);
    }

    public function update(TaskRequest $request, Project $project, ProjectTask $task): RedirectResponse
    {
        abort_if($task->project_id !== $project->id, 404);

        $task->update($request->validated());

        return redirect()
            ->route('projects.show', $project->uuid)
            ->with('success', 'Task updated.');
    }

    public function destroy(Project $project, ProjectTask $task): RedirectResponse
    {
        abort_if($task->project_id !== $project->id, 404);

        $task->delete();

        return redirect()
            ->route('projects.show', $project->uuid)
            ->with('success', 'Task removed.');
    }

    public function updateStatus(\Illuminate\Http\Request $request, Project $project, ProjectTask $task): RedirectResponse
    {
        abort_if($task->project_id !== $project->id, 404);

        $validated = $request->validate([
            'status' => ['required', \Illuminate\Validation\Rule::in(\Modules\Project\Enums\TaskStatus::values())],
        ]);

        $task->update($validated);

        return back()->with('success', 'Task status updated.');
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