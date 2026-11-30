<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Qui a pris la mesure actuelle, et quand (elle peut être corrigée).
        Schema::table('triages', function (Blueprint $table) {
            $table->foreignId('measured_by')->nullable()->after('reasons')->constrained('users')->restrictOnDelete();
            $table->timestamp('measured_at')->nullable()->after('measured_by');
        });

        DB::table('triages')->update([
            'measured_by' => DB::raw('nurse_id'),
            'measured_at' => DB::raw('recorded_at'),
        ]);

        // Mesures remplacées, conservées telles quelles (TRI-3).
        Schema::create('triage_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('triage_id')->constrained('triages')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->unsignedTinyInteger('spo2');
            $table->unsignedSmallInteger('heart_rate');
            $table->unsignedTinyInteger('respiratory_rate');
            $table->unsignedSmallInteger('systolic_blood_pressure');
            $table->unsignedSmallInteger('temperature_tenths');
            $table->unsignedTinyInteger('pain');
            $table->string('consciousness', 20);
            $table->json('symptoms');
            $table->unsignedTinyInteger('priority');
            $table->json('reasons');
            $table->foreignId('measured_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('measured_at');

            $table->unique(['triage_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('triage_measurements');

        Schema::table('triages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('measured_by');
            $table->dropColumn('measured_at');
        });
    }
};
