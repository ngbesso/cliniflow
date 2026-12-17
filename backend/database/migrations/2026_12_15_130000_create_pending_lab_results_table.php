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
        // Résultats du DME dont le NAM ne correspond à aucun dossier : mis de
        // côté, à rapprocher. Ils quittent la table une fois rattachés.
        Schema::create('pending_lab_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Un résultat n'est jamais mis de côté deux fois.
            $table->string('external_id', 64)->unique();
            // Donnée de santé : le NAM est chiffré, comme dans « patients ».
            $table->text('nam_encrypted');
            $table->string('code', 20);
            $table->string('label');
            $table->decimal('value', 14, 4);
            $table->string('unit', 30);
            $table->decimal('reference_low', 14, 4)->nullable();
            $table->decimal('reference_high', 14, 4)->nullable();
            $table->timestamp('observed_at')->index();
            // created_at : première réception, conservée si le DME le renvoie.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pending_lab_results');
    }
};
