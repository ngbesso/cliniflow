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
        Schema::create('lab_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Identifiant du résultat dans le DME : l'unicité rend l'import
            // idempotent, même si deux imports tournent en même temps.
            $table->string('external_id', 64)->unique();
            $table->foreignUuid('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('code', 20);
            $table->string('label');
            // Décimal, pas flottant : 5.8 reste 5.8, sans erreur d'arrondi.
            $table->decimal('value', 14, 4);
            $table->string('unit', 30);
            $table->decimal('reference_low', 14, 4)->nullable();
            $table->decimal('reference_high', 14, 4)->nullable();
            $table->timestamp('observed_at');
            $table->timestamps();

            $table->index(['patient_id', 'observed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_results');
    }
};
