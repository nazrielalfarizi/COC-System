<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel History (TH) – PRD Bagian 7.2
 */
return new class extends Migration
{
    public function up(): void
    {
        // TH_Dokumen_CoC
        Schema::create('coc_documents', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number')->unique();               // BR-03 / NFR-04
            $table->enum('form_type', ['minor', 'major']);             // Form Minor (Template B) / Form Major (Template A)
            $table->foreignId('template_id')->constrained();           // versi template yang melekat (FR-04)
            $table->foreignId('parent_document_id')->nullable()->constrained('coc_documents'); // Form Major -> Form Minor
            $table->string('serial_number');
            $table->string('title');
            $table->string('revision', 20)->default('0');
            $table->text('reason')->nullable();                        // reason for revision
            $table->string('product_type');                            // product identification: type
            $table->string('approval_target')->nullable();             // target approval
            $table->string('reference_number')->nullable();            // Form Minor D. Reference (EST/Form 248)
            $table->enum('change_kind', ['repair', 'alteration'])->nullable(); // Form Minor E. Yes/Repair atau No/Alteration
            $table->text('change_kind_justification')->nullable();
            $table->date('created_date');                              // Tanggal Pembuatan (BR-05)
            $table->string('process_status');                          // status proses (FR-15)
            $table->enum('final_status', ['major', 'minor'])->nullable(); // status akhir (BR-16)
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index('serial_number');
        });

        // TH_Penugasan_Panel (penugasan per panel 0-8 dalam satu dokumen)
        Schema::create('panel_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coc_document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('panel_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->enum('affiliation', ['cve', 'awo']);
            $table->string('status')->default('assigned');
            $table->foreignId('assigned_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['coc_document_id', 'panel_id', 'user_id']);
        });

        // TH_Penugasan_Personel
        Schema::create('personnel_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coc_document_id')->constrained()->cascadeOnDelete();
            $table->enum('kind', ['prepared', 'verified', 'approved']);
            $table->foreignId('user_id')->constrained();
            $table->boolean('is_creator')->default(false);
            $table->timestamps();
            $table->unique(['coc_document_id', 'kind', 'user_id']);
        });

        // TH_Jawaban
        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coc_document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained();
            $table->enum('decision', ['yes', 'no', 'na'])->nullable();
            $table->text('justification')->nullable();
            $table->foreignId('filled_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['coc_document_id', 'question_id']);
        });

        // TH_Persetujuan
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coc_document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('round')->default(1);              // putaran pengajuan
            $table->enum('kind', ['approved'])->default('approved');   // jenis peran persetujuan
            $table->foreignId('user_id')->constrained();
            $table->enum('action', ['pending', 'approve', 'reject'])->default('pending');
            $table->text('comment')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();
        });

        // TH_Arsip
        Schema::create('archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coc_document_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->unsignedInteger('file_version')->default(1);
            $table->timestamp('archived_at');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // TH_Log_Aktivitas
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('action');
            $table->nullableMorphs('subject');
            $table->text('summary');
            $table->timestamps();
        });

        // TH_Notifikasi
        Schema::create('coc_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coc_document_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('code', 10);                                // N-01..N-06
            $table->text('message');
            $table->string('url')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['coc_notifications', 'activity_logs', 'archives', 'approvals', 'answers',
                  'personnel_assignments', 'panel_assignments', 'coc_documents'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
