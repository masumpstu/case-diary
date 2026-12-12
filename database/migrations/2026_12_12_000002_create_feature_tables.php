<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('legal_case_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('hearing_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('channel', 20)->default('sms'); // sms, whatsapp
            $t->string('type', 30)->default('manual'); // reminder_before, reminder_day, result, manual, bulk, otp
            $t->string('to', 30);
            $t->text('message');
            $t->string('status', 20)->default('pending'); // scheduled, pending, sent, delivered, failed, cancelled
            $t->unsignedSmallInteger('segments')->default(1);
            $t->timestamp('scheduled_at')->nullable()->index();
            $t->timestamp('sent_at')->nullable();
            $t->string('provider_message_id')->nullable()->index();
            $t->text('provider_response')->nullable();
            $t->string('error')->nullable();
            $t->timestamps();
            $t->index(['hearing_id', 'type', 'channel']);
        });

        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->foreignId('legal_case_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('folder')->default('General');
            $t->string('title');
            $t->json('tags')->nullable();
            $t->boolean('shared_with_client')->default(false);
            $t->longText('ocr_text')->nullable();
            $t->unsignedInteger('current_version')->default(1);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('document_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version')->default(1);
            $t->string('path');
            $t->string('original_name')->nullable();
            $t->string('mime', 100)->nullable();
            $t->unsignedBigInteger('size')->default(0);
            $t->unsignedSmallInteger('pages')->nullable();
            $t->string('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->foreignId('legal_case_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('receipt_no', 40)->index();
            $t->decimal('amount', 12, 2);
            $t->string('method', 30)->default('cash');
            $t->date('paid_at');
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->foreignId('legal_case_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('category', 60)->default('general');
            $t->decimal('amount', 12, 2);
            $t->date('spent_at');
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('draft_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('category', 40)->default('petition');
            $t->longText('body');
            $t->timestamps();
        });

        Schema::create('drafts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->foreignId('legal_case_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('draft_template_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->longText('body');
            $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 30);
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('description');
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['chamber_id', 'created_at']);
        });

        Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('endpoint');
            $t->string('endpoint_hash', 64)->unique();
            $t->string('public_key')->nullable();
            $t->string('auth_token')->nullable();
            $t->string('content_encoding', 20)->nullable();
            $t->timestamps();
        });

        Schema::create('client_otps', function (Blueprint $t) {
            $t->id();
            $t->string('mobile', 20)->index();
            $t->string('code_hash');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamps();
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'client_otps', 'push_subscriptions', 'activity_logs', 'drafts', 'draft_templates', 'expenses', 'payments', 'document_versions', 'documents', 'message_logs'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
