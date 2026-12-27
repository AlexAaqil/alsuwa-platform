<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_time_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->cascadeOnDelete();
            $table->foreignId('task_id')
                ->nullable()
                ->constrained('project_tasks')
                ->nullOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->date('log_date');
            $table->integer('minutes')->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_billable')->default(false);
            $table->timestamps();

            $table->index('project_id');
            $table->index('task_id');
            $table->index('user_id');
            $table->index('log_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_time_logs');
    }
};