<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OffreEmploi extends Model
{
    use HasFactory;

    protected $table = 'offres_emploi';

    protected $fillable = [
        'titre',
        'description',
        'exigences',
        'lieu_travail',
        'type_contrat',
        'salaire_min',
        'salaire_max',
        'date_publication',
        'date_expiration',
        'statut',
        'created_by',
    ];

    protected $casts = [
        'date_publication' => 'date:Y-m-d',
        'date_expiration' => 'date:Y-m-d',
        'salaire_min' => 'float',
        'salaire_max' => 'float',
    ];

    // Relations
    public function candidatures(): HasMany
    {
        return $this->hasMany(Candidature::class);
    }
}