<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Le poste vient maintenant de post_id : l'ancien champ texte ne doit plus être obligatoire. */
return new class extends Migration
{
    public function up(): void
    {
        // Sur une nouvelle base, la colonne est déjà facultative
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE employes MODIFY poste VARCHAR(255) NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('employes')->whereNull('poste')->update(['poste' => '']);
            DB::statement('ALTER TABLE employes MODIFY poste VARCHAR(255) NOT NULL');
        }
    }
};
