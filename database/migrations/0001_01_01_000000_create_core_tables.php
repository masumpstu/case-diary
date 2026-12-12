<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('name_en')->nullable();
            $t->string('type', 20)->default('monthly'); // trial, monthly, yearly
            $t->decimal('price', 10, 2)->default(0);
            $t->unsignedInteger('duration_days')->default(30);
            $t->unsignedInteger('max_cases')->nullable();
            $t->unsignedInteger('max_storage_mb')->nullable();
            $t->unsignedInteger('max_users')->nullable();
            $t->unsignedInteger('sms_credits')->default(0);
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->boolean('is_default_trial')->default(false);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('chambers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('name_en')->nullable();
            $t->string('owner_name')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('email')->nullable();
            $t->text('address')->nullable();
            $t->string('bar_association')->nullable();
            $t->string('logo')->nullable();
            $t->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20)->default('trial'); // trial, active, suspended, expired
            $t->date('subscription_ends_at')->nullable();
            $t->integer('sms_balance')->default(0);
            $t->unsignedBigInteger('storage_used')->default(0);
            $t->json('settings')->nullable();
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone', 30)->nullable();
            $t->string('role', 20)->default('owner'); // super_admin, owner, junior, clerk, accountant
            $t->string('designation')->nullable();
            $t->string('avatar')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('email_verified_at')->nullable();
            $t->string('password');
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery_codes')->nullable();
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });

        Schema::create('subscription_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('amount', 10, 2)->default(0);
            $t->string('method', 40)->nullable();
            $t->string('trx_id')->nullable();
            $t->string('sender_number', 30)->nullable();
            $t->string('status', 20)->default('pending'); // pending, approved, rejected
            $t->date('period_start')->nullable();
            $t->date('period_end')->nullable();
            $t->unsignedInteger('sms_credits')->default(0);
            $t->text('note')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->longText('value')->nullable();
            $t->timestamps();
        });

        Schema::create('custom_fonts', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('file');
            $t->string('format', 20)->default('truetype');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['custom_fonts', 'settings', 'subscription_payments', 'sessions', 'password_reset_tokens', 'users', 'chambers', 'plans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
