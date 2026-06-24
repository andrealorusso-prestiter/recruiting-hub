<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidati', function (Blueprint $table) {
            $table->increments('id_candidato');
            $table->tinyInteger('anonimo')->default(0)->comment('0=No, 1=Sì');
            $table->string('nome', 100)->nullable();
            $table->string('cognome', 100)->nullable();
            $table->string('email', 255);
            $table->string('path_cv', 500)->nullable()->comment('Path relativo al file CV');
            $table->string('path_foto', 500)->nullable()->comment('Path relativo alla foto profilo');
            $table->date('data_creazione');
            $table->time('ora_creazione');
            $table->date('ultimo_aggiornamento');
            $table->time('ora_ultimo_aggiornamento');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidati');
    }
};
