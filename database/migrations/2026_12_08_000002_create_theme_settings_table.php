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
        Schema::create('theme_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('central_website_id')->unique();
            $table->unsignedBigInteger('central_theme_id')->nullable();
            $table->string('theme_name')->nullable();
            $table->string('primary_color', 50)->nullable();
            $table->string('secondary_color', 50)->nullable();
            $table->string('background_color', 50)->nullable();
            $table->string('surface_color', 50)->nullable();
            $table->string('text_color', 50)->nullable();
            $table->string('heading_font')->nullable();
            $table->string('body_font')->nullable();
            $table->json('heading_styles')->nullable();
            $table->json('button_config')->nullable();
            $table->json('navbar_config')->nullable();
            $table->json('layout_config')->nullable();
            $table->string('background_image_url', 2048)->nullable();
            $table->longText('custom_css')->nullable();
            $table->json('raw_config')->nullable();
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
        Schema::dropIfExists('theme_settings');
    }
};
