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
        Schema::create('codebasehub_site_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('central_website_id')->unique();
            $table->string('name')->nullable();
            $table->string('domain')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 50)->default('active');
            $table->string('logo_url', 2048)->nullable();
            $table->string('favicon_url', 2048)->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 100)->nullable();
            $table->text('contact_address')->nullable();
            $table->string('business_hours')->nullable();
            $table->json('social_links')->nullable();
            $table->json('seo_defaults')->nullable();
            $table->json('public_config')->nullable();
            $table->string('source', 50)->default('codebasehub');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('codebasehub_site_profiles');
    }
};
