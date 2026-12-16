<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_import_id')->constrained('audit_imports')->cascadeOnDelete();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->enum('alat', ['axe', 'wave', 'equal_access']);
            $table->string('rule_id')->nullable();
            $table->string('kriteria_wcag', 50)->nullable();
            $table->enum('level', ['A', 'AA', 'AAA', 'lainnya'])->default('lainnya');
            $table->string('dampak')->nullable();
            $table->text('selector');
            $table->string('selector_norm', 255);
            $table->enum('tipe', ['pelanggaran', 'perlu_tinjau']);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_counted')->default(false);
            $table->foreignId('unique_issue_id')->nullable()->constrained('unique_issues')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_findings');
    }
};
