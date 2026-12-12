<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('category', 30)->default('district'); // supreme, district, magistrate, metropolitan, tribunal, custom
            $t->string('division')->nullable();
            $t->string('division_en')->nullable();
            $t->string('district')->nullable();
            $t->string('district_en')->nullable();
            $t->string('name_bn');
            $t->string('name_en')->nullable();
            $t->string('search_text', 600)->nullable()->index();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('court_usages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->foreignId('court_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('uses')->default(0);
            $t->timestamp('last_used_at')->nullable();
            $t->unique(['chamber_id', 'court_id']);
        });

        Schema::create('clients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('father_name')->nullable();
            $t->string('mobile', 20)->index();
            $t->string('whatsapp', 20)->nullable();
            $t->string('nid', 30)->nullable();
            $t->string('email')->nullable();
            $t->text('address')->nullable();
            $t->string('photo')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('sms_enabled')->default(true);
            $t->boolean('whatsapp_enabled')->default(true);
            $t->boolean('portal_enabled')->default(true);
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('legal_cases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('case_no', 100)->index();
            $t->string('case_type', 100)->nullable();
            $t->string('section_law')->nullable();
            $t->string('court_name')->nullable();
            $t->string('client_side', 30)->nullable();
            $t->string('first_party')->nullable();
            $t->string('second_party')->nullable();
            $t->string('opposite_lawyer')->nullable();
            $t->string('opposite_lawyer_phone', 30)->nullable();
            $t->date('filing_date')->nullable();
            $t->string('status', 20)->default('running'); // running, won, lost, disposed, order
            $t->date('next_hearing_date')->nullable()->index();
            $t->decimal('agreed_fee', 12, 2)->default(0);
            $t->text('description')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('case_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->foreignId('legal_case_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 30)->default('note');
            $t->string('title');
            $t->text('body')->nullable();
            $t->date('event_date')->nullable();
            $t->timestamps();
        });

        Schema::create('hearings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->foreignId('legal_case_id')->constrained()->cascadeOnDelete();
            $t->date('hearing_date')->index();
            $t->string('hearing_time', 10)->nullable();
            $t->string('purpose')->nullable();
            $t->text('result')->nullable();
            $t->string('status', 20)->default('scheduled'); // scheduled, done, cancelled
            $t->foreignId('previous_hearing_id')->nullable()->constrained('hearings')->nullOnDelete();
            $t->foreignId('next_hearing_id')->nullable()->constrained('hearings')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('result_at')->nullable();
            $t->timestamps();
        });

        Schema::create('daily_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('legal_case_id')->nullable()->constrained()->nullOnDelete();
            $t->date('note_date')->index();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->constrained()->cascadeOnDelete();
            $t->foreignId('legal_case_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->text('description')->nullable();
            $t->date('due_date')->nullable();
            $t->string('priority', 10)->default('normal');
            $t->boolean('is_done')->default(false);
            $t->timestamp('done_at')->nullable();
            $t->timestamps();
        });

        Schema::create('lawyers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chamber_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('bar_association')->nullable();
            $t->string('mobile', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('enrollment_no')->nullable();
            $t->string('practice_court')->nullable();
            $t->text('address')->nullable();
            $t->timestamps();
        });

        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->date('date')->index();
            $t->date('end_date')->nullable();
            $t->string('title_bn');
            $t->string('title_en')->nullable();
            $t->string('type', 20)->default('public'); // public, court, vacation
            $t->boolean('is_approximate')->default(false);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['holidays', 'lawyers', 'tasks', 'daily_notes', 'hearings', 'case_events', 'legal_cases', 'clients', 'court_usages', 'courts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
