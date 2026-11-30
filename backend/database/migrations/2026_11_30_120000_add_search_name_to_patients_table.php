<?php

use App\Features\Patient\Infrastructure\Persistence\SearchName;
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
        Schema::table('patients', function (Blueprint $table) {
            $table->string('search_name')->default('')->after('first_name')->index();
        });

        // Remplit la colonne pour les dossiers déjà enregistrés.
        DB::table('patients')->orderBy('id')->each(function (object $patient) {
            DB::table('patients')->where('id', $patient->id)->update([
                'search_name' => SearchName::of($patient->last_name, $patient->first_name),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropIndex(['search_name']);
            $table->dropColumn('search_name');
        });
    }
};
