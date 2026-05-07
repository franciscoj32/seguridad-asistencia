<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reporter_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('coordinator_id')->nullable()->constrained('coordinator_profiles')->nullOnDelete();
            $table->string('type', 40);
            $table->string('severity', 20);
            $table->timestamp('occurred_at');
            $table->text('description');
            $table->string('status', 20)->default('abierto');
            $table->string('evidence_path')->nullable();
            $table->json('metadata_json')->nullable();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'occurred_at']);
            $table->index(['site_id', 'occurred_at']);
            $table->index(['post_id', 'occurred_at']);
            $table->index(['severity', 'status']);
            $table->index(['reporter_user_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
