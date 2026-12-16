<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manual_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unique_issue_id')->constrained('unique_issues')->cascadeOnDelete();
            $table->enum('alat_sampel', ['axe', 'wave', 'equal_access']);
            $table->enum('hasil', ['menunggu', 'benar_masalah', 'positif_palsu'])->default('menunggu');
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->bigInteger('seed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_verifications');
    }
};
