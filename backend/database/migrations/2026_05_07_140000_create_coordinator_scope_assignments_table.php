<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coordinator_scope_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coordinator_id')->constrained('coordinator_profiles')->cascadeOnDelete();
            $table->string('scope_type', 20);
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('assignment_status', 20)->default('vigente');
            $table->unsignedInteger('priority')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'assignment_status']);
            $table->index(['coordinator_id', 'assignment_status']);
            $table->index(['scope_type', 'assignment_status']);
            $table->index(['starts_at', 'ends_at']);
            $table->index(['zone_id', 'assignment_status']);
            $table->index(['site_id', 'assignment_status']);
            $table->index(['post_id', 'assignment_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coordinator_scope_assignments');
    }
};
