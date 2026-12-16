<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained('websites')->cascadeOnDelete();
            $table->enum('sumber', ['form', 'impor']);
            $table->enum('perangkat', ['seluler', 'komputer']);
            $table->boolean('tugas1');
            $table->boolean('tugas2');
            $table->boolean('tugas3');
            $table->boolean('is_valid')->default(true);
            $table->string('alasan_tidak_valid')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_responses');
    }
};
