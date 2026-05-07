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
        Schema::table('companies', function (Blueprint $table) {
            $table->string('slug', 100)->nullable()->after('name');
            $table->string('brand_name')->nullable()->after('slug');
            $table->string('logo_path')->nullable()->after('address');
            $table->string('primary_color', 20)->nullable()->after('logo_path');
            $table->string('secondary_color', 20)->nullable()->after('primary_color');
            $table->string('timezone', 64)->default('America/Lima')->after('secondary_color');
            $table->string('locale', 16)->default('es_PE')->after('timezone');
            $table->json('settings_json')->nullable()->after('locale');

            $table->unique('slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn([
                'slug',
                'brand_name',
                'logo_path',
                'primary_color',
                'secondary_color',
                'timezone',
                'locale',
                'settings_json',
            ]);
        });
    }
};
