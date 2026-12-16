<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_imports', function (Blueprint $table) {
            $table->id();
            $table->enum('alat', ['axe', 'wave', 'equal_access', 'gabungan']);
            $table->string('nama_berkas');
            $table->unsignedInteger('jumlah_valid')->default(0);
            $table->unsignedInteger('jumlah_ditolak')->default(0);
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_imports');
    }
};
