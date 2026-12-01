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
        Schema::table('triages', function (Blueprint $table) {
            $table->foreignId('taken_in_charge_by')->nullable()->after('validated_at')->constrained('users')->restrictOnDelete();
            $table->timestamp('taken_in_charge_at')->nullable()->after('taken_in_charge_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('triages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('taken_in_charge_by');
            $table->dropColumn('taken_in_charge_at');
        });
    }
};
