<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * L'interface et la validation utilisent « conge_paye », « rtt »... alors que la colonne
 * n'acceptait que « conges_payes », « maladie »... : aucune demande ne pouvait être enregistrée.
 */
return new class extends Migration
{
    private const VALEURS = [
        'conges_payes' => 'conge_paye',
        'maladie' => 'conge_maladie',
        'maternite' => 'conge_maternite',
        'paternite' => 'conge_paternite',
        'sans_solde' => 'conge_sans_solde',
    ];

    public function up(): void
    {
        // Les nouvelles bases ont déjà une colonne texte
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE conges MODIFY type_conge VARCHAR(30) NOT NULL');
        }

        foreach (self::VALEURS as $ancienne => $nouvelle) {
            DB::table('conges')->where('type_conge', $ancienne)->update(['type_conge' => $nouvelle]);
        }
    }

    public function down(): void
    {
        foreach (self::VALEURS as $ancienne => $nouvelle) {
            DB::table('conges')->where('type_conge', $nouvelle)->update(['type_conge' => $ancienne]);
        }
    }
};
