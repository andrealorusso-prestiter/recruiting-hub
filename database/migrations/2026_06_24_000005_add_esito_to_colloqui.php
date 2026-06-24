<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('colloqui', function (Blueprint $table) {
            $table->enum('esito', ['positivo', 'negativo', 'annullato'])
                ->nullable()
                ->after('stato');
        });
    }

    public function down(): void
    {
        Schema::table('colloqui', function (Blueprint $table) {
            $table->dropColumn('esito');
        });
    }
};
