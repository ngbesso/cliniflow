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
            $table->foreignId('validated_by')->nullable()->after('status')->constrained('users')->restrictOnDelete();
            $table->timestamp('validated_at')->nullable()->after('validated_by');

            // File d'attente : triages validés, du plus urgent au moins urgent,
            // puis par heure de validation.
            $table->index(['status', 'priority', 'validated_at'], 'triages_queue_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('triages', function (Blueprint $table) {
            $table->dropIndex('triages_queue_index');
            $table->dropConstrainedForeignId('validated_by');
            $table->dropColumn('validated_at');
        });
    }
};
