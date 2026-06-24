<?php
// database/migrations/2026_06_24_000002_create_colloqui_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colloqui', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('id_candidato');
            $table->foreignId('invitato_da')->constrained('users')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->enum('stato', ['invitato', 'prenotato', 'presentato'])->default('invitato');
            $table->date('slot_data')->nullable();
            $table->time('slot_ora')->nullable();
            $table->string('google_event_id', 255)->nullable();
            $table->date('token_scade_il');
            $table->timestamp('inviato_il');
            $table->timestamp('prenotato_il')->nullable();
            $table->timestamps();

            $table->foreign('id_candidato')
                ->references('id_candidato')
                ->on('candidati')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('colloqui');
    }
};
