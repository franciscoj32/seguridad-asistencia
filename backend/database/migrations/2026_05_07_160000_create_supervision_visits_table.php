<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supervision_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coordinator_id')->constrained('coordinator_profiles')->cascadeOnDelete();
            $table->foreignId('coordinator_scope_assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('visited_at');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('result', 30);
            $table->text('notes')->nullable();
            $table->unsignedInteger('evidence_count')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'visited_at']);
            $table->index(['coordinator_id', 'visited_at']);
            $table->index(['site_id', 'visited_at']);
            $table->index(['post_id', 'visited_at']);
            $table->index(['result', 'visited_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supervision_visits');
    }
};
