<?php

namespace Modules\Project\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Project\Http\Requests\TimeLogRequest;
use Modules\Project\Models\Project;
use Modules\Project\Models\ProjectTask;
use Modules\Project\Models\ProjectTimeLog;
use Modules\User\Models\User;

class TimeLogController extends Controller
{
    public function store(TimeLogRequest $request, Project $project): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = $data['user_id'] ?? $request->user()->id;
        $data['project_id'] = $project->id;

        ProjectTimeLog::create($data);

        return back()->with('success', 'Time logged.');
    }

    public function update(TimeLogRequest $request, Project $project, ProjectTimeLog $timeLog): RedirectResponse
    {
        abort_if($timeLog->project_id !== $project->id, 404);

        $data = $request->validated();
        $data['user_id'] = $data['user_id'] ?? $timeLog->user_id;

        $timeLog->update($data);

        return back()->with('success', 'Time log updated.');
    }

    public function destroy(Project $project, ProjectTimeLog $timeLog): RedirectResponse
    {
        abort_if($timeLog->project_id !== $project->id, 404);

        $timeLog->delete();

        return back()->with('success', 'Time log removed.');
    }
}