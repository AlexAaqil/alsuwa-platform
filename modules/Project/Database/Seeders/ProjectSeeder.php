<?php

namespace Modules\Project\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CRM\Models\Company;
use Modules\Project\Enums\DeliveryStatus;
use Modules\Project\Enums\ProjectStatus;
use Modules\Project\Enums\ProjectType;
use Modules\Project\Enums\TaskPriority;
use Modules\Project\Enums\TaskStatus;
use Modules\Project\Models\Project;
use Modules\Project\Models\ProjectMilestone;
use Modules\Project\Models\ProjectTask;
use Modules\Project\Models\ProjectTimeLog;
use Modules\User\Models\User;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->first();  // assume at least one user exists

        // 1. Internal — Alsuwa ERP itself
        $erp = Project::updateOrCreate(
            ['slug' => 'alsuwa-erp'],
            [
                'name' => 'Alsuwa ERP',
                'description' => 'Internal ERP to manage sales, catalogue, projects and finance.',
                'project_type' => ProjectType::Internal,
                'status' => ProjectStatus::Active,
                'delivery_status' => DeliveryStatus::InProgress,
                'start_date' => now()->subMonths(2)->toDateString(),
                'deadline' => now()->addMonths(4)->toDateString(),
                'project_value' => null,
                'project_cost' => null,
                'currency' => 'KES',
                'billable' => false,
                'is_active' => true,
                'lead_id' => $admin?->id,
                'created_by' => $admin?->id,
            ],
        );

        $this->seedMilestones($erp, [
            ['name' => 'Auth + Users', 'due_date' => now()->subMonth()->toDateString(), 'is_completed' => true],
            ['name' => 'Catalogue', 'due_date' => now()->subWeeks(3)->toDateString(), 'is_completed' => true],
            ['name' => 'CRM — Companies & Contacts', 'due_date' => now()->subWeeks(2)->toDateString(), 'is_completed' => true],
            ['name' => 'CRM — Leads', 'due_date' => now()->subWeek()->toDateString(), 'is_completed' => true],
            ['name' => 'Projects', 'due_date' => now()->addWeek()->toDateString(), 'is_completed' => false],
            ['name' => 'Sales', 'due_date' => now()->addMonth()->toDateString(), 'is_completed' => false],
            ['name' => 'Finance', 'due_date' => now()->addMonths(2)->toDateString(), 'is_completed' => false],
        ]);

        $this->seedTasks($erp, $admin, [
            ['title' => 'Leads pipeline stages', 'status' => TaskStatus::Done, 'priority' => TaskPriority::High],
            ['title' => 'Lead win → company flow', 'status' => TaskStatus::Done, 'priority' => TaskPriority::High],
            ['title' => 'Projects backend', 'status' => TaskStatus::InProgress, 'priority' => TaskPriority::High],
            ['title' => 'Projects UI', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::High],
            ['title' => 'Sales quotation module', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::Medium],
        ]);

        // 2. Client project — Nairobi Coffee
        $coffee = Company::where('name_normalized', 'nairobicoffeeco')->first();

        if ($coffee) {
            $posProject = Project::updateOrCreate(
                ['slug' => 'nairobi-coffee-pos-rollout'],
                [
                    'name' => 'Nairobi Coffee — POS Rollout',
                    'description' => 'Rollout of POS hardware and software across 4 branches.',
                    'project_type' => ProjectType::Client,
                    'status' => ProjectStatus::Active,
                    'delivery_status' => DeliveryStatus::InProgress,
                    'company_id' => $coffee->id,
                    'start_date' => now()->subWeeks(3)->toDateString(),
                    'deadline' => now()->addWeeks(3)->toDateString(),
                    'project_value' => 480000,
                    'project_cost' => 210000,
                    'currency' => 'KES',
                    'billable' => true,
                    'is_active' => true,
                    'lead_id' => $admin?->id,
                    'created_by' => $admin?->id,
                ],
            );

            $this->seedMilestones($posProject, [
                ['name' => 'Hardware delivered', 'due_date' => now()->subWeek()->toDateString(), 'is_completed' => true],
                ['name' => 'Branch 1 & 2 live', 'due_date' => now()->toDateString(), 'is_completed' => false],
                ['name' => 'Branch 3 & 4 live', 'due_date' => now()->addWeeks(2)->toDateString(), 'is_completed' => false],
                ['name' => 'Handover', 'due_date' => now()->addWeeks(3)->toDateString(), 'is_completed' => false],
            ]);

            $this->seedTasks($posProject, $admin, [
                ['title' => 'Install hardware — Branch 1', 'status' => TaskStatus::Done, 'priority' => TaskPriority::High],
                ['title' => 'Install hardware — Branch 2', 'status' => TaskStatus::InProgress, 'priority' => TaskPriority::High],
                ['title' => 'Staff training session', 'status' => TaskStatus::Todo, 'priority' => TaskPriority::Medium],
            ]);

            // Some time logs to make the show page feel lived in
            if ($admin) {
                ProjectTimeLog::updateOrCreate(
                    ['project_id' => $posProject->id, 'user_id' => $admin->id, 'log_date' => now()->subDays(2)->toDateString()],
                    ['minutes' => 270, 'notes' => 'Hardware install, Branch 1', 'is_billable' => true],
                );
                ProjectTimeLog::updateOrCreate(
                    ['project_id' => $posProject->id, 'user_id' => $admin->id, 'log_date' => now()->subDay()->toDateString()],
                    ['minutes' => 360, 'notes' => 'Configuration and setup', 'is_billable' => true],
                );
            }
        }

        // 3. Pitch project — an MVP demo
        $pitch = Project::updateOrCreate(
            ['slug' => 'fleet-tracking-mvp'],
            [
                'name' => 'Fleet Tracking MVP',
                'description' => 'Minimal fleet dashboard to pitch to Coastal Freight.',
                'project_type' => ProjectType::Pitch,
                'status' => ProjectStatus::Planned,
                'delivery_status' => DeliveryStatus::NotStarted,
                'start_date' => now()->addWeek()->toDateString(),
                'deadline' => now()->addWeeks(5)->toDateString(),
                'project_value' => null,
                'project_cost' => null,
                'currency' => 'KES',
                'billable' => false,
                'is_active' => true,
                'lead_id' => $admin?->id,
                'created_by' => $admin?->id,
            ],
        );

        $this->seedMilestones($pitch, [
            ['name' => 'Scope agreed', 'due_date' => now()->addWeek()->toDateString(), 'is_completed' => false],
            ['name' => 'Prototype', 'due_date' => now()->addWeeks(3)->toDateString(), 'is_completed' => false],
            ['name' => 'Demo to prospect', 'due_date' => now()->addWeeks(5)->toDateString(), 'is_completed' => false],
        ]);
    }

    private function seedMilestones(Project $project, array $milestones): void
    {
        foreach ($milestones as $i => $m) {
            ProjectMilestone::updateOrCreate(
                ['project_id' => $project->id, 'name' => $m['name']],
                [
                    'description' => $m['description'] ?? null,
                    'due_date' => $m['due_date'] ?? null,
                    'is_completed' => $m['is_completed'] ?? false,
                    'is_billable' => $m['is_billable'] ?? false,
                    'amount' => $m['amount'] ?? null,
                    'sort_order' => $i,
                ],
            );
        }
    }

    private function seedTasks(Project $project, ?User $assignee, array $tasks): void
    {
        foreach ($tasks as $t) {
            ProjectTask::updateOrCreate(
                ['project_id' => $project->id, 'title' => $t['title']],
                [
                    'description' => $t['description'] ?? null,
                    'status' => $t['status'],
                    'priority' => $t['priority'],
                    'assignee_id' => $assignee?->id,
                    'due_date' => $t['due_date'] ?? now()->addWeeks(2)->toDateString(),
                ],
            );
        }
    }
}