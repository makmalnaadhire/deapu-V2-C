<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lighthouse_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->enum('perangkat', ['seluler', 'komputer']);
            $table->unsignedTinyInteger('percobaan');
            $table->double('skor');
            $table->double('fcp_s');
            $table->double('lcp_s');
            $table->double('tbt_ms');
            $table->double('cls');
            $table->string('versi');
            $table->date('tanggal_uji');
            $table->timestamps();

            $table->unique(
                ['page_id', 'perangkat', 'percobaan'],
                'lighthouse_runs_page_device_trial_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lighthouse_runs');
    }
};
