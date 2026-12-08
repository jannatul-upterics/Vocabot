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
        Schema::create('codebasehub_sync_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('central_website_id')->index();
            $table->string('direction', 20)->default('pull');
            $table->string('scope', 50)->default('full');
            $table->string('status', 30)->default('running')->index();
            $table->json('summary')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('codebasehub_sync_logs');
    }
};
