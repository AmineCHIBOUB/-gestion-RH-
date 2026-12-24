<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'description',
        'categorie',
        'chemin',
        'type',
        'taille',
        'departement_id',
        'employe_id',
        'statut',
    ];

    protected $hidden = ['chemin'];

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'departement_id');
    }

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }

    /** Employés qui ont ouvert le document. */
    public function lecteurs(): BelongsToMany
    {
        return $this->belongsToMany(Employe::class, 'document_employe')->withPivot('lu', 'date_lecture')->withTimestamps();
    }

    /** Documents personnels, de son département, ou partagés avec tous. */
    public function scopeVisiblesPar($query, Employe $employe)
    {
        return $query->where('statut', 'actif')->where(fn ($q) => $q
            ->where('employe_id', $employe->id)
            ->orWhere(fn ($q) => $q->whereNull('employe_id')->where(fn ($q) => $q
                ->whereNull('departement_id')->orWhere('departement_id', $employe->department_id))));
    }
}
