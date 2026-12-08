<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('page_sections')) {
            Schema::create('page_sections', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
                $table->unsignedBigInteger('central_website_id')->index();
                $table->unsignedBigInteger('central_section_id')->nullable()->index();
                $table->string('section_name');
                $table->string('section_type');
                $table->integer('sort_order')->default(0);
                $table->boolean('is_visible')->default(true);
                $table->json('content')->nullable();
                $table->json('settings')->nullable();
                $table->foreignId('featured_media_id')->nullable()->constrained('media_assets')->nullOnDelete();
                $table->string('source', 50)->default('codebasehub');
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();

                $table->index(['page_id', 'sort_order']);
                $table->unique(['page_id', 'central_section_id']);
            });

            return;
        }

        $defaultWebsiteId = (int) config('codebasehub.website_id', 4) ?: 4;

        Schema::table('page_sections', function (Blueprint $table): void {
            if (! Schema::hasColumn('page_sections', 'central_website_id')) {
                $table->unsignedBigInteger('central_website_id')->default(0)->after('page_id')->index();
            }
            if (! Schema::hasColumn('page_sections', 'is_visible')) {
                $table->boolean('is_visible')->default(true)->after('sort_order');
            }
            if (! Schema::hasColumn('page_sections', 'settings')) {
                $table->json('settings')->nullable()->after('content');
            }
            if (! Schema::hasColumn('page_sections', 'featured_media_id')) {
                $table->foreignId('featured_media_id')->nullable()->after('settings')->constrained('media_assets')->nullOnDelete();
            }
            if (! Schema::hasColumn('page_sections', 'source')) {
                $table->string('source', 50)->default('codebasehub')->after('featured_media_id');
            }
            if (! Schema::hasColumn('page_sections', 'synced_at')) {
                $table->timestamp('synced_at')->nullable()->after('source');
            }
        });

        DB::table('page_sections')->where('central_website_id', 0)->update([
            'central_website_id' => $defaultWebsiteId,
        ]);

        if (Schema::hasColumn('page_sections', 'status')) {
            DB::statement('UPDATE page_sections SET is_visible = CASE WHEN status = 1 THEN 1 ELSE 0 END');
        }

        Schema::table('page_sections', function (Blueprint $table): void {
            if (! Schema::hasIndex('page_sections', 'page_sections_page_id_sort_order_index')) {
                $table->index(['page_id', 'sort_order']);
            }
            if (! Schema::hasIndex('page_sections', 'page_sections_page_id_central_section_id_unique')) {
                $table->unique(['page_id', 'central_section_id']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('page_sections') && ! Schema::hasColumn('page_sections', 'status')) {
            Schema::dropIfExists('page_sections');
        }
    }
};
