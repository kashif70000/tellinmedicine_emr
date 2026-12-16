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
        if (Schema::hasTable('directory_facilities')) {
            return;
        }

        Schema::create('directory_facilities', function (Blueprint $table) {
            $table->id();
            $table->string('facility_type', 30);
            $table->string('name', 255);
            $table->string('category', 255)->nullable();
            $table->string('street_address', 255)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('state', 60)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('country', 10)->default('US');
            $table->string('phone', 40)->nullable();
            $table->string('fax', 40)->nullable();
            $table->text('website')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('npi', 10)->nullable()->index();
            $table->string('cms_facility_id', 30)->nullable()->index();
            $table->string('clia_number', 30)->nullable()->index();
            $table->decimal('rating', 3, 2)->nullable();
            $table->unsignedInteger('review_count')->default(0);
            $table->string('hospital_type', 100)->nullable();
            $table->string('ownership', 100)->nullable();
            $table->boolean('emergency_services')->nullable();
            $table->string('primary_source', 50)->nullable();
            $table->json('sources_found')->nullable();
            $table->string('external_id', 191)->nullable()->index();
            $table->text('external_url')->nullable();
            $table->string('dedupe_key', 191)->unique();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['country', 'facility_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserve imported directory_facilities data on rollback unless explicitly dropped.
    }
};
