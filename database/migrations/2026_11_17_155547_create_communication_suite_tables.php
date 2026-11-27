<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notification_templates')) {
            Schema::create('notification_templates', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->string('event_key');
                $table->string('channel', 20);
                $table->string('locale', 5)->default('en');
                $table->string('subject')->nullable();
                $table->text('body');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['event_key', 'channel', 'locale'], 'notif_tpl_event_channel_locale');
            });
        }

        if (! Schema::hasTable('message_dispatches')) {
            Schema::create('message_dispatches', function (Blueprint $table) {
                $table->id();
                $table->string('event_key');
                $table->string('channel', 20);
                $table->string('recipient_type')->nullable();
                $table->unsignedBigInteger('recipient_id')->nullable();
                $table->string('recipient_address')->nullable();
                $table->string('locale', 5)->default('en');
                $table->string('subject')->nullable();
                $table->text('body');
                $table->string('status', 20)->default('pending');
                $table->string('provider')->nullable();
                $table->string('provider_message_id')->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->json('meta')->nullable();
                $table->timestamp('queued_at')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('failed_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'channel']);
                $table->index(['event_key', 'created_at']);
                $table->index(['recipient_type', 'recipient_id'], 'msg_dispatch_recipient_idx');
            });
        }

        if (! Schema::hasTable('alert_rules')) {
            Schema::create('alert_rules', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->string('name');
                $table->string('event_key');
                $table->string('severity', 20)->default('warning');
                $table->json('threshold')->nullable();
                $table->json('notify_roles')->nullable();
                $table->json('channels')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('notices')) {
            Schema::create('notices', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('title_hi')->nullable();
                $table->text('body');
                $table->text('body_hi')->nullable();
                $table->string('audience', 30)->default('all');
                $table->string('status', 20)->default('draft');
                $table->timestamp('published_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->index(['status', 'published_at']);
            });
        }

        if (! Schema::hasTable('complaints')) {
            Schema::create('complaints', function (Blueprint $table) {
                $table->id();
                $table->string('ticket_no')->unique();
                $table->string('subject');
                $table->text('body');
                $table->string('category', 40)->default('general');
                $table->string('status', 20)->default('open');
                $table->string('priority', 20)->default('normal');
                $table->foreignId('raised_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->text('resolution_notes')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('complaint_messages')) {
            Schema::create('complaint_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->text('body');
                $table->boolean('is_internal')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_messages');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('notices');
        Schema::dropIfExists('alert_rules');
        Schema::dropIfExists('message_dispatches');
        Schema::dropIfExists('notification_templates');
    }
};
