<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survey_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_response_id')->constrained('survey_responses')->cascadeOnDelete();
            $table->enum('instrumen', ['nielsen', 'sus']);
            $table->unsignedTinyInteger('nomor_butir');
            $table->unsignedTinyInteger('nilai');

            $table->unique(
                ['survey_response_id', 'instrumen', 'nomor_butir'],
                'survey_answers_response_instrument_item_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_answers');
    }
};
