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
        if (! Schema::hasTable('pages')) {
            Schema::create('pages', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('central_website_id')->index();
                $table->unsignedBigInteger('central_page_id')->index();
                $table->string('title');
                $table->string('slug');
                $table->text('description')->nullable();
                $table->longText('content')->nullable();
                $table->string('page_type', 100)->nullable();
                $table->string('template', 100)->nullable();
                $table->boolean('is_homepage')->default(false)->index();
                $table->string('status', 50)->default('draft')->index();
                $table->string('seo_title')->nullable();
                $table->text('seo_description')->nullable();
                $table->string('canonical_url', 2048)->nullable();
                $table->string('robots')->nullable();
                $table->string('og_title')->nullable();
                $table->text('og_description')->nullable();
                $table->string('og_image', 2048)->nullable();
                $table->foreignId('featured_media_id')->nullable()->constrained('media_assets')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->string('source', 50)->default('codebasehub');
                $table->string('last_pushed_hash', 64)->nullable();
                $table->timestamp('local_modified_at')->nullable();
                $table->timestamp('last_pushed_at')->nullable();
                $table->timestamp('synced_at')->nullable();
                $table->softDeletes();
                $table->timestamps();

                $table->unique(['central_website_id', 'central_page_id']);
                $table->unique(['central_website_id', 'slug']);
            });

            return;
        }

        $defaultWebsiteId = (int) config('codebasehub.website_id', 4) ?: 4;

        Schema::table('pages', function (Blueprint $table): void {
            if (! Schema::hasColumn('pages', 'central_website_id')) {
                $table->unsignedBigInteger('central_website_id')->default(0)->after('id')->index();
            }
            if (! Schema::hasColumn('pages', 'description')) {
                $table->text('description')->nullable()->after('slug');
            }
            if (! Schema::hasColumn('pages', 'template')) {
                $table->string('template', 100)->nullable()->after('page_type');
            }
            if (! Schema::hasColumn('pages', 'seo_title')) {
                $table->string('seo_title')->nullable()->after('content');
            }
            if (! Schema::hasColumn('pages', 'seo_description')) {
                $table->text('seo_description')->nullable()->after('seo_title');
            }
            if (! Schema::hasColumn('pages', 'robots')) {
                $table->string('robots')->nullable()->after('canonical_url');
            }
            if (! Schema::hasColumn('pages', 'og_title')) {
                $table->string('og_title')->nullable()->after('robots');
            }
            if (! Schema::hasColumn('pages', 'og_description')) {
                $table->text('og_description')->nullable()->after('og_title');
            }
            if (! Schema::hasColumn('pages', 'featured_media_id')) {
                $table->foreignId('featured_media_id')->nullable()->after('og_image')->constrained('media_assets')->nullOnDelete();
            }
            if (! Schema::hasColumn('pages', 'metadata')) {
                $table->json('metadata')->nullable()->after('featured_media_id');
            }
            if (! Schema::hasColumn('pages', 'source')) {
                $table->string('source', 50)->default('codebasehub')->after('metadata');
            }
            if (! Schema::hasColumn('pages', 'last_pushed_hash')) {
                $table->string('last_pushed_hash', 64)->nullable()->after('source');
            }
            if (! Schema::hasColumn('pages', 'local_modified_at')) {
                $table->timestamp('local_modified_at')->nullable()->after('last_pushed_hash');
            }
            if (! Schema::hasColumn('pages', 'last_pushed_at')) {
                $table->timestamp('last_pushed_at')->nullable()->after('local_modified_at');
            }
            if (! Schema::hasColumn('pages', 'synced_at')) {
                $table->timestamp('synced_at')->nullable()->after('last_pushed_at');
            }
            if (! Schema::hasColumn('pages', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        DB::table('pages')->where('central_website_id', 0)->update([
            'central_website_id' => $defaultWebsiteId,
        ]);

        if (Schema::hasColumn('pages', 'meta_title')) {
            DB::statement('UPDATE pages SET seo_title = meta_title WHERE seo_title IS NULL AND meta_title IS NOT NULL');
        }
        if (Schema::hasColumn('pages', 'meta_description')) {
            DB::statement('UPDATE pages SET seo_description = meta_description WHERE seo_description IS NULL AND meta_description IS NOT NULL');
        }
        if (Schema::hasColumn('pages', 'template_slug')) {
            DB::statement('UPDATE pages SET template = template_slug WHERE template IS NULL AND template_slug IS NOT NULL');
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE pages MODIFY page_type VARCHAR(100) NULL DEFAULT NULL');
            DB::statement("ALTER TABLE pages MODIFY status VARCHAR(50) NOT NULL DEFAULT 'draft'");
            DB::table('pages')->where('status', '1')->update(['status' => 'published']);
            DB::table('pages')->where('status', '0')->update(['status' => 'draft']);
        }

        Schema::table('pages', function (Blueprint $table): void {
            if (Schema::hasIndex('pages', 'pages_slug_unique')) {
                $table->dropUnique('pages_slug_unique');
            }
            if (! Schema::hasIndex('pages', 'pages_central_website_id_central_page_id_unique')) {
                $table->unique(['central_website_id', 'central_page_id']);
            }
            if (! Schema::hasIndex('pages', 'pages_central_website_id_slug_unique')) {
                $table->unique(['central_website_id', 'slug']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserve pre-existing tables safely if needed; fresh installs drop cleanly
        if (Schema::hasTable('pages') && ! Schema::hasColumn('pages', 'sections_data')) {
            Schema::dropIfExists('pages');
        }
    }
};
