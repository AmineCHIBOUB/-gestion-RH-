<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametres', function (Blueprint $table) {
            $table->string('cle', 50)->primary();
            $table->json('valeur');
            $table->timestamps();
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->string('categorie', 30)->default('autre');
            // Rempli pour un document personnel (contrat, avenant...), vide pour un document partagé
            $table->foreignId('employe_id')->nullable()->constrained('employes')->cascadeOnDelete();
        });

        Schema::table('bulletins_paie', function (Blueprint $table) {
            $table->decimal('retenue_absence', 10, 2)->default(0);
            $table->decimal('remboursements', 10, 2)->default(0);
        });

        Schema::table('candidatures', function (Blueprint $table) {
            $table->dateTime('date_entretien')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('candidatures', fn (Blueprint $table) => $table->dropColumn('date_entretien'));
        Schema::table('bulletins_paie', fn (Blueprint $table) => $table->dropColumn(['retenue_absence', 'remboursements']));
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employe_id');
            $table->dropColumn('categorie');
        });
        Schema::dropIfExists('parametres');
    }
};
