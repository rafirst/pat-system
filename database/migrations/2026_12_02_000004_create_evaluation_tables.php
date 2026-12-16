<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hrd_inputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->json('counts'); // {rule_key: jumlah}
            $table->timestamps();
            $table->unique(['period_id', 'employee_id']);
        });

        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            // null = karyawan tanpa atasan (dinilai oleh Direksi)
            $table->foreignId('evaluator_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('status', 12)->default('draft'); // draft | submitted | returned | final
            $table->text('catatan_kembali')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('filled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['period_id', 'employee_id']);
            $table->index(['period_id', 'evaluator_employee_id']);
        });

        Schema::create('evaluation_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('period_criterion_id')->constrained('period_criteria')->cascadeOnDelete();
            $table->decimal('nilai', 5, 2);
            $table->timestamps();
            $table->unique(['evaluation_id', 'period_criterion_id']);
        });

        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->decimal('nilai_hrd', 9, 4);
            $table->decimal('nilai_atasan', 9, 4);
            $table->decimal('nilai_pat', 9, 4);
            $table->string('grade', 2);
            $table->string('keterangan');
            $table->decimal('kenaikan_persen', 5, 2)->default(0);
            $table->decimal('gaji_terakhir', 14, 2)->nullable();
            $table->decimal('besaran_kenaikan', 14, 2)->nullable();
            $table->json('snapshot'); // nama, nik, cabang, jabatan, divisi, atasan
            $table->timestamps();
            $table->unique(['period_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('results');
        Schema::dropIfExists('evaluation_scores');
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('hrd_inputs');
    }
};
