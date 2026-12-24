<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Candidature extends Model
{
    use HasFactory;

    protected $fillable = [
        'offre_emploi_id',
        'nom_candidat',
        'prenom_candidat',
        'email_candidat',
        'telephone_candidat',
        'lettre_motivation',
        'cv_path',
        'statut',
        'date_candidature',
        'date_entretien',
        'notes_rh',
    ];

    protected $casts = [
        'date_candidature' => 'date:Y-m-d',
        'date_entretien' => 'datetime:Y-m-d\TH:i',
    ];

    protected $hidden = ['cv_path'];
    protected $appends = ['a_un_cv'];

    public function getAUnCvAttribute(): bool
    {
        return (bool) $this->cv_path;
    }

    // Relations
    public function offreEmploi(): BelongsTo
    {
        return $this->belongsTo(OffreEmploi::class);
    }
}