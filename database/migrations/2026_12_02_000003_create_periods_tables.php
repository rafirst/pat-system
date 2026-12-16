<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->string('nama');
            $table->string('status', 10)->default('draft'); // draft | open | closed
            $table->date('deadline')->nullable();
            $table->decimal('bobot_hrd', 5, 2)->default(50);
            $table->decimal('bobot_atasan', 5, 2)->default(50);
            $table->decimal('persen_kuota', 5, 2)->default(15);
            $table->string('mode_pembulatan', 20)->default('floor_min1');
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        // Snapshot per periode
        Schema::create('period_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->string('nama');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('period_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->string('grade', 2);
            $table->decimal('min_score', 6, 2);
            $table->decimal('kenaikan_persen', 5, 2)->default(0);
            $table->string('keterangan');
            $table->timestamps();
        });

        Schema::create('period_hrd_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->string('rule_key', 40);
            $table->string('label');
            $table->string('kategori', 10); // abnormal | sanksi
            $table->decimal('bobot', 6, 3);
            $table->timestamps();
            $table->unique(['period_id', 'rule_key']);
        });

        Schema::create('period_extensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evaluator_employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('deadline');
            $table->timestamps();
            $table->unique(['period_id', 'evaluator_employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('period_extensions');
        Schema::dropIfExists('period_hrd_rules');
        Schema::dropIfExists('period_grades');
        Schema::dropIfExists('period_criteria');
        Schema::dropIfExists('periods');
    }
};
