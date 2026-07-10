<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // O Laravel exige plural minúsculo: "desenhos"
        Schema::create('desenhos', function (Blueprint $table) {
            $table->id(); // O ID deve ser sempre o primeiro!
            $table->foreignId('quadro_id')->constrained('quadros')->onDelete('cascade');
            $table->string('cor');
            $table->text('points'); // Mudamos de json para text para o SQLite não falhar
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('desenhos');
    }
};