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
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('central_website_id')->index();
            $table->unsignedBigInteger('central_setting_id')->nullable()->index();
            $table->string('key');
            $table->longText('value')->nullable();
            $table->string('type', 50)->default('string');
            $table->string('group', 100)->default('general');
            $table->string('visibility', 50)->default('public');
            $table->boolean('is_tenant_owned')->default(false);
            $table->string('source', 50)->default('codebasehub');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['central_website_id', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
