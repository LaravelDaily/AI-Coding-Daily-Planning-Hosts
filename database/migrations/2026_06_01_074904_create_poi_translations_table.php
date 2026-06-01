<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poi_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('point_of_interest_id')->constrained('points_of_interest')->cascadeOnDelete();
            $table->string('locale');
            $table->text('note')->nullable();
            $table->timestamp('manually_edited_at')->nullable();
            $table->boolean('source_stale')->default(false);
            $table->timestamps();

            $table->unique(['point_of_interest_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poi_translations');
    }
};
