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
        Schema::create('studio_artworks', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('product_id')->nullable()->unique();
            $table->string('archive_number')->unique();
            $table->string('title');
            $table->string('medium');
            $table->string('dimensions');
            $table->date('completion_date');
            $table->boolean('is_original')->default(true);
            $table->boolean('is_signed')->default(true);
            $table->boolean('is_dated')->default(true);
            $table->boolean('is_numbered')->default(true);
            $table->string('certificate_status')->default('pending');
            $table->string('status')->default('available')->index();
            $table->string('public_image_path')->nullable();
            $table->string('production_asset_path')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('sold_at')->nullable();
            $table->timestamp('relist_authorized_at')->nullable();
            $table->timestamps();
        });

        Schema::create('studio_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artwork_id')->constrained('studio_artworks')->cascadeOnDelete();
            $table->unsignedInteger('cart_id')->index();
            $table->uuid('uuid')->unique();
            $table->string('status')->default('active')->index();
            $table->timestamp('expires_at')->index();
            $table->timestamp('released_at')->nullable();
            $table->string('release_reason')->nullable();
            $table->timestamps();
            $table->unique(['artwork_id', 'cart_id']);
        });

        Schema::create('studio_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artwork_id')->unique()->constrained('studio_artworks')->restrictOnDelete();
            $table->unsignedInteger('customer_id')->nullable()->index();
            $table->unsignedInteger('order_id')->index();
            $table->string('order_reference');
            $table->string('guest_email')->nullable()->index();
            $table->string('status')->default('pending')->index();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('studio_claim_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entitlement_id')->constrained('studio_entitlements')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('studio_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entitlement_id')->constrained('studio_entitlements')->restrictOnDelete();
            $table->uuid('uuid')->unique();
            $table->json('snapshot');
            $table->string('private_path');
            $table->char('checksum', 64);
            $table->timestamp('issued_at');
            $table->foreignId('supersedes_id')->nullable()->constrained('studio_certificates')->nullOnDelete();
            $table->timestamp('superseded_at')->nullable();
            $table->text('superseded_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('studio_merchandise_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artwork_id')->constrained('studio_artworks')->cascadeOnDelete();
            $table->unsignedInteger('product_id');
            $table->unsignedSmallInteger('discount_basis_points')->default(0);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['artwork_id', 'product_id']);
        });

        Schema::create('studio_production_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artwork_id')->constrained('studio_artworks')->restrictOnDelete();
            $table->unsignedInteger('order_id');
            $table->unsignedInteger('order_item_id')->unique();
            $table->string('status')->default('pending')->index();
            $table->json('artwork_snapshot');
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamps();
        });

        Schema::create('studio_timeline_entries', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 10)->default('en');
            $table->string('date_label');
            $table->string('title');
            $table->text('summary');
            $table->longText('body');
            $table->string('image_path')->nullable();
            $table->text('source_notes')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('studio_journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 10)->default('en');
            $table->string('slug');
            $table->string('title');
            $table->text('excerpt');
            $table->longText('body');
            $table->string('author');
            $table->string('hero_image_path')->nullable();
            $table->string('hero_alt')->nullable();
            $table->string('status')->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->string('seo_title')->nullable();
            $table->string('seo_description')->nullable();
            $table->boolean('feature_on_homepage')->default(false);
            $table->timestamps();
            $table->unique(['locale', 'slug']);
        });

        Schema::create('studio_newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('locale', 10);
            $table->string('status')->default('pending')->index();
            $table->char('confirmation_token_hash', 64)->nullable()->unique();
            $table->timestamp('consented_at')->nullable();
            $table->string('consent_source');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('studio_visitor_sessions', function (Blueprint $table) {
            $table->id();
            $table->char('session_hash', 64)->unique();
            $table->date('visited_on')->index();
            $table->string('user_agent_family')->nullable();
            $table->timestamps();
        });

        Schema::create('studio_payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider');
            $table->string('provider_event_id');
            $table->char('payload_checksum', 64);
            $table->string('status')->default('received')->index();
            $table->timestamp('processed_at')->nullable();
            $table->text('failure_message')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_event_id']);
        });

        Schema::create('studio_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('studio_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('admin_id')->nullable()->index();
            $table->string('action');
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->text('reason')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('studio_audit_logs');
        Schema::dropIfExists('studio_settings');
        Schema::dropIfExists('studio_payment_events');
        Schema::dropIfExists('studio_visitor_sessions');
        Schema::dropIfExists('studio_newsletter_subscribers');
        Schema::dropIfExists('studio_journal_entries');
        Schema::dropIfExists('studio_timeline_entries');
        Schema::dropIfExists('studio_production_jobs');
        Schema::dropIfExists('studio_merchandise_offers');
        Schema::dropIfExists('studio_certificates');
        Schema::dropIfExists('studio_claim_tokens');
        Schema::dropIfExists('studio_entitlements');
        Schema::dropIfExists('studio_reservations');
        Schema::dropIfExists('studio_artworks');
    }
};
