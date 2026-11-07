<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saw_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_period_id')->constrained('evaluation_periods')->cascadeOnDelete();
            $table->foreignId('mitra_id')->constrained('mitras')->cascadeOnDelete();
            $table->json('normalized_scores');
            $table->json('weighted_scores');
            $table->decimal('final_score', 8, 3);
            $table->unsignedInteger('rank')->index();
            $table->string('recommendation', 50);
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->unique(['evaluation_period_id', 'mitra_id'], 'saw_period_mitra_unique');
            $table->index(['evaluation_period_id', 'rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saw_results');
    }
};
