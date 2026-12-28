<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('reference')->unique();

            $table->date('expense_date');
            $table->foreignId('expense_category_id')
                ->nullable()
                ->constrained('expense_categories')
                ->nullOnDelete();

            $table->string('vendor')->nullable();
            $table->string('description');

            $table->foreignId('project_id')
                ->nullable()
                ->constrained('projects')
                ->nullOnDelete();

            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('KES');

            $table->string('payment_method')->nullable();
            $table->string('reference_number')->nullable();

            $table->text('notes')->nullable();

            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('expense_date');
            $table->index('expense_category_id');
            $table->index('project_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};