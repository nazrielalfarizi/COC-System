<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel Master (TM) – PRD Bagian 7.1
 */
return new class extends Migration
{
    public function up(): void
    {
        // TM_Panel
        Schema::create('panels', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('number')->unique(); // 0..8
            $table->string('name');
            $table->timestamps();
        });

        // Afiliasi pengguna (bagian dari TM_Pengguna): satu orang bisa punya beberapa afiliasi
        Schema::create('user_affiliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['staff', 'spv', 'mgr', 'cve', 'awo']); // BR-02
            $table->foreignId('panel_id')->nullable()->constrained(); // wajib untuk CVE/AWO
            $table->timestamps();
            $table->unique(['user_id', 'type', 'panel_id']);
        });

        // TM_Template (Template A = Form Major / EST Form 248, Template B = Form Minor / EST Form 241)
        Schema::create('templates', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['A', 'B']);
            $table->string('form_code');            // EST/Form 248 atau EST/Form 241
            $table->string('name');
            $table->unsignedInteger('version');
            $table->enum('status', ['draft', 'active', 'retired'])->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['type', 'version']);
        });

        // Bagian form, mis. "F. ALTERATION", "G. REPAIR", "D. RESULT OF TYPE DESIGN CHANGES ANALYSIS"
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained()->cascadeOnDelete();
            $table->string('code', 5);              // huruf bagian: D, E, F, ...
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->boolean('is_assignable')->default(true); // E. Target Approval = tidak ditugaskan
            // Form Minor: bagian F hanya dipakai bila E = Alteration, bagian G bila E = Repair
            $table->string('branch', 20)->nullable();   // alteration | repair | null
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Kriteria = pengelompokan pertanyaan (mis. "1. AIRFRAME MAJOR ALTERATION").
        // Panel ditentukan per pertanyaan (lihat tabel questions), sesuai Excel Role & CoC Workflow.
        Schema::create('criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->string('group_label')->nullable(); // mis. GENERAL CRITERIA / SPESIFIC CRITERIA
            $table->string('name');
            $table->string('number', 10)->nullable();   // nomor tampilan kriteria, mis. 1, 2
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // TM_Pertanyaan
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('criteria')->cascadeOnDelete();
            $table->string('number', 20);           // nomor tampilan, mis. a, a.1, 10
            $table->text('text');
            // "Questioner Panel n": hanya CVE/AWO panel ini yang mengisi pertanyaan
            $table->foreignId('panel_id')->nullable()->constrained();
            $table->unsignedTinyInteger('level')->default(0);   // 0 = butir utama, 1 = sub-butir (a.1, b.1)
            $table->boolean('is_heading')->default(false);      // judul butir tanpa jawaban, mis. "10. Appreciable effect ..."

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Counter Booking Number (anti duplikasi, PRD 6.1)
        Schema::create('booking_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('period')->unique();     // mis. "2026" (reset tahunan) atau "2026-12" (bulanan) atau "all"
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_sequences');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('criteria');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('templates');
        Schema::dropIfExists('user_affiliations');
        Schema::dropIfExists('panels');
    }
};
