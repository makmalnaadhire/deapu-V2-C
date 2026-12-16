<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('websites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->string('url');
            $table->enum('jenis', ['portal_utama', 'perangkat_daerah']);
            $table->boolean('disurvei')->default(false);
            $table->string('survey_token', 32)->unique()->nullable();
            $table->enum('status', ['aktif', 'gagal_dimuat'])->default('aktif');
            $table->text('alasan_status')->nullable();
            $table->date('tanggal_cek')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('websites');
    }
};
