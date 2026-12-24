<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametre extends Model
{
    protected $primaryKey = 'cle';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['cle', 'valeur'];
    protected $casts = ['valeur' => 'array'];

    private const DEFAUTS = [
        'entreprise' => ['nom' => 'Mon entreprise', 'email' => '', 'telephone' => '', 'adresse' => '', 'jours_conges' => 25],
        'paie' => ['taux_cotisations' => 22, 'taux_impot' => 5, 'heures_semaine' => 35, 'majoration_1' => 25, 'majoration_2' => 50],
    ];

    public static function lire(string $cle): array
    {
        return array_merge(self::DEFAUTS[$cle], self::find($cle)?->valeur ?? []);
    }

    public static function ecrire(string $cle, array $valeur): array
    {
        self::updateOrCreate(['cle' => $cle], ['valeur' => array_merge(self::lire($cle), $valeur)]);

        return self::lire($cle);
    }
}
