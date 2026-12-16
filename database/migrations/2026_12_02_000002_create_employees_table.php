<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 40)->unique();
            $table->string('nama');
            $table->string('cabang')->nullable();
            $table->string('jabatan')->nullable();
            $table->string('divisi')->nullable();
            $table->foreignId('atasan_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('tanggal_masuk')->nullable();
            $table->decimal('gaji_terakhir', 14, 2)->nullable();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
