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
        Schema::create('triages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('nurse_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('spo2');
            $table->unsignedSmallInteger('heart_rate');
            $table->unsignedTinyInteger('respiratory_rate');
            $table->unsignedSmallInteger('systolic_blood_pressure');
            // En dixièmes de degré (372 = 37,2 °C) : pas d'arrondi de nombre à virgule.
            $table->unsignedSmallInteger('temperature_tenths');
            $table->unsignedTinyInteger('pain');
            $table->string('consciousness', 20);
            $table->json('symptoms');
            $table->unsignedTinyInteger('priority');
            $table->json('reasons');
            $table->string('status', 20);
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['patient_id', 'status']);
            $table->index(['status', 'priority']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('triages');
    }
};
