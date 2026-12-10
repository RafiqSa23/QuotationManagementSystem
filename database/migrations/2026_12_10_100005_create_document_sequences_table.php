<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('prefix', 20)->default('QT');
            $table->smallInteger('year');
            $table->smallInteger('month');
            $table->integer('last_sequence')->default(0);
            $table->timestamps();

            $table->unique(['prefix', 'year', 'month'], 'idx_document_sequences_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};
