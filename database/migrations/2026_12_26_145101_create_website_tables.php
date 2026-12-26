<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('website_pages')->nullOnDelete();
            $table->string('slug', 120)->unique();
            $table->string('template', 30)->default('standard');
            $table->string('title', 180);
            $table->string('nav_label', 60)->nullable();
            $table->string('hero_title', 180)->nullable();
            $table->string('hero_subtitle', 400)->nullable();
            $table->string('hero_image')->nullable();
            $table->longText('body')->nullable();
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('og_image')->nullable();
            $table->boolean('show_in_header')->default(false);
            $table->boolean('show_in_footer')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('website_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_page_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30)->default('text');
            $table->string('heading', 180)->nullable();
            $table->string('subheading', 400)->nullable();
            $table->longText('body')->nullable();
            $table->string('image_path')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->string('video_path')->nullable();
            $table->string('button_label', 60)->nullable();
            $table->string('button_url', 500)->nullable();
            $table->json('items')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('website_posts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('excerpt', 400)->nullable();
            $table->longText('body')->nullable();
            $table->string('image_path')->nullable();
            $table->string('attachment_path')->nullable();
            $table->date('event_date')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('is_pinned')->default(false);
            $table->timestamps();
        });

        Schema::create('website_gallery_items', function (Blueprint $table) {
            $table->id();
            $table->string('album', 100)->default('School');
            $table->string('title', 180)->nullable();
            $table->string('image_path')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('website_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->string('email', 120)->nullable();
            $table->string('subject', 180)->nullable();
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['website_messages', 'website_gallery_items', 'website_posts', 'website_sections', 'website_pages'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
