<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('locale'); // possible values: en, es, de, fr, it, ru, uk
            $table->text('house_rules')->nullable();
            $table->text('checkin_instructions')->nullable();
            $table->text('local_tips')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('manually_edited_at')->nullable();
            $table->boolean('source_stale')->default(false);
            $table->timestamps();

            $table->unique(['property_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_translations');
    }
};
