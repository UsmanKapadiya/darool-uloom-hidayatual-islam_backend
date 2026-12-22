<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Key/value groups: site, contact, about, stats, social, donation, hero
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('category', 20)->index(); // deeni | skill
            $table->string('title');
            $table->string('title_local')->nullable(); // Gujarati / Urdu name
            $table->string('slug')->unique();
            $table->string('summary', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('icon', 40)->nullable();
            $table->string('image')->nullable();
            $table->string('duration')->nullable();
            $table->string('eligibility')->nullable();
            $table->string('audience')->nullable(); // e.g. "Gents & Ladies"
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_local')->nullable();
            $table->unsignedInteger('count')->nullable();
            $table->string('description', 500)->nullable();
            $table->string('icon', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_local')->nullable();
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('status', 20)->default('ongoing'); // planned | ongoing | completed
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('introductions', function (Blueprint $table) {
            $table->id();
            $table->string('language', 20)->unique(); // english, gujarati, urdu, arabic, hindi
            $table->string('language_name');
            $table->string('native_name')->nullable();
            $table->string('direction', 3)->default('ltr');
            $table->string('title');
            $table->longText('content')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('gallery_albums', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 40)->default('campus')->index();
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->date('event_date')->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_album_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->string('caption')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('venue')->nullable();
            $table->dateTime('event_date')->nullable()->index();
            $table->string('youtube_url')->nullable();
            $table->string('youtube_id', 20)->nullable();
            $table->string('thumbnail')->nullable();
            $table->boolean('is_live')->default(false);
            $table->boolean('is_published')->default(true);
            $table->foreignId('gallery_album_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('magazines', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedInteger('issue_no')->nullable();
            $table->date('issue_month')->nullable()->index();
            $table->string('language', 20)->nullable();
            $table->string('description', 500)->nullable();
            $table->string('thumbnail')->nullable();
            $table->string('pdf_path')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('image')->nullable();
            $table->string('link_url')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name');
            $table->string('branch')->nullable();
            $table->string('account_name');
            $table->string('account_number', 40);
            $table->string('ifsc', 20)->nullable();
            $table->string('micr', 20)->nullable();
            $table->string('swift', 20)->nullable();
            $table->string('upi_id')->nullable();
            $table->string('qr_image')->nullable();
            $table->string('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['bank_accounts', 'notices', 'magazines', 'events', 'gallery_images', 'gallery_albums',
            'introductions', 'projects', 'achievements', 'courses', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
