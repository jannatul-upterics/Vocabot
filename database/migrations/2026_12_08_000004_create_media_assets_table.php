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
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('central_website_id')->index();
            $table->unsignedBigInteger('central_media_id')->nullable()->index();
            $table->string('collection', 100)->nullable();
            $table->string('file_name');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('remote_url', 2048);
            $table->string('remote_url_hash', 64)->index();
            $table->string('local_path')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->string('alt_text')->nullable();
            $table->text('caption')->nullable();
            $table->json('metadata')->nullable();
            $table->string('source', 50)->default('codebasehub');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['central_website_id', 'central_media_id']);
            $table->unique(['central_website_id', 'remote_url_hash']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_assets');
    }
};
