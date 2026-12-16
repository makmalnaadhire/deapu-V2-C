<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unique_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->string('kriteria_wcag', 50);
            $table->string('selector_norm', 255);
            $table->boolean('terdeteksi_axe')->default(false);
            $table->boolean('terdeteksi_wave')->default(false);
            $table->boolean('terdeteksi_equal_access')->default(false);
            $table->timestamps();

            $table->unique(
                ['page_id', 'kriteria_wcag', 'selector_norm'],
                'unique_issues_page_wcag_selector_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unique_issues');
    }
};
