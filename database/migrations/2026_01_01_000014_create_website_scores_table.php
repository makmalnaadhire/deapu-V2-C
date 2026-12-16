<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('snapshot_id')->constrained('index_snapshots')->cascadeOnDelete();
            $table->foreignId('website_id')->constrained('websites')->cascadeOnDelete();
            $table->double('nilai_akses_mentah');
            $table->double('ia');
            $table->double('ip');
            $table->double('iu')->nullable();
            $table->double('ipp');
            $table->enum('jenis_ipp', ['penuh', 'teknis']);
            $table->unsignedInteger('peringkat');
            $table->unsignedTinyInteger('tingkatan');
            $table->timestamps();

            $table->unique(['snapshot_id', 'website_id'], 'website_scores_snapshot_website_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_scores');
    }
};
