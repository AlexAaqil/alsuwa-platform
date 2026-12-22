<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('slug')->unique();

            // Person
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('mobile')->nullable();
            $table->string('position')->nullable();

            // Company (free-text while prospect; FK when won)
            $table->string('company_name')->nullable();
            $table->foreignId('company_id')
                ->nullable()
                ->constrained('companies')
                ->nullOnDelete();

            // Pipeline
            $table->string('pipeline_stage')->default('lead');
            $table->string('source')->default('other');
            $table->decimal('estimated_value', 15, 2)->nullable();
            $table->string('currency', 3)->default('KES');

            // Meta
            $table->text('notes')->nullable();
            $table->text('lost_reason')->nullable();

            $table->foreignId('owner_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('pipeline_stage');
            $table->index('source');
            $table->index('is_active');
            $table->index('owner_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};