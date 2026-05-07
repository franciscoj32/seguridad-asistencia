<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_contract_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('legacy_work_point_id')->nullable()->constrained('work_points')->nullOnDelete();
            $table->string('code', 50);
            $table->string('name');
            $table->string('type', 50);
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('allowed_radius_meters');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
            $table->index(['site_id', 'is_active']);
            $table->index(['zone_id', 'is_active']);
            $table->index(['company_id', 'site_id']);
            $table->unique(['site_id', 'code']);
            $table->unique('legacy_work_point_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
