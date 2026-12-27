<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            // Classification
            $table->string('project_type')->default('client');
            $table->string('status')->default('planned');
            $table->string('delivery_status')->nullable();

            // Links — all nullable (internal projects have none)
            $table->foreignId('company_id')
                ->nullable()
                ->constrained('companies')
                ->nullOnDelete();
            $table->foreignId('lead_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Dates & money
            $table->date('start_date')->nullable();
            $table->date('deadline')->nullable();
            $table->decimal('project_value', 15, 2)->nullable();
            $table->decimal('project_cost', 15, 2)->nullable();
            $table->string('currency', 3)->default('KES');
            $table->boolean('billable')->default(false);

            // Meta
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('project_type');
            $table->index('status');
            $table->index('is_active');
            $table->index('lead_id');
            $table->index('company_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};