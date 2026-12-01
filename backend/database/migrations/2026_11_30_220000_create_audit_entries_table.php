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
        Schema::create('audit_entries', function (Blueprint $table) {
            $table->id();
            // Jamais de suppression en cascade : elle effacerait des entrées
            // sans déclencher les triggers.
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 50);
            $table->foreignUuid('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('ip_address', 45);
            // Pas de created_at ni d'updated_at : une entrée ne change jamais.
            $table->timestamp('occurred_at');
        });

        try {
            $this->forbid('update');
            $this->forbid('delete');
        } catch (Throwable $error) {
            // MySQL n'annule pas un CREATE TABLE : sans ce nettoyage, la table
            // resterait sans protection et bloquerait la prochaine tentative.
            Schema::drop('audit_entries');

            throw $error;
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('audit_entries')->exists()) {
            throw new RuntimeException('Le journal d\'audit contient des entrées : il ne peut pas être supprimé.');
        }

        Schema::drop('audit_entries');
    }

    /**
     * La base refuse elle-même l'opération, même sans passer par l'application.
     */
    private function forbid(string $operation): void
    {
        $refuse = match (DB::getDriverName()) {
            'mysql' => "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_entries: append only'",
            'sqlite' => "SELECT RAISE(ABORT, 'audit_entries: append only')",
            default => throw new RuntimeException('Base non prise en charge : le journal d\'audit ne serait pas protégé.'),
        };

        DB::unprepared("CREATE TRIGGER audit_entries_no_{$operation} BEFORE {$operation} ON audit_entries FOR EACH ROW BEGIN {$refuse}; END");
    }
};
