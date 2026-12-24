<?php

namespace App\Http\Requests;

use App\Models\Conge;
use App\Support\JoursOuvres;
use Illuminate\Foundation\Http\FormRequest;

class StoreCongeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // Un employé demande pour lui-même, et ne peut pas créer un congé déjà approuvé
        if (!in_array($this->user()->role, ['admin', 'rh'])) {
            $this->merge(['employe_id' => $this->user()->employe?->id, 'statut' => 'en_attente']);
        }
    }

    public function rules(): array
    {
        return [
            'employe_id' => 'required|exists:employes,id',
            'type_conge' => 'required|in:' . implode(',', Conge::TYPES),
            // Un arrêt maladie se déclare souvent après coup
            'date_debut' => 'required|date|' . ($this->type_conge === 'conge_maladie' ? 'after:-1 month' : 'after_or_equal:today'),
            'date_fin' => 'required|date|after_or_equal:date_debut|before:+2 years',
            'motif' => 'nullable|string|max:1000',
            'statut' => 'nullable|in:en_attente,approuve,refuse',
        ];
    }

    public function messages(): array
    {
        return [
            'employe_id.required' => "Votre compte n'est lié à aucune fiche employé. Contactez les RH.",
            'date_debut.after' => 'La date de début est trop ancienne.',
            'date_debut.after_or_equal' => 'La date de début est déjà passée.',
            'date_fin.after_or_equal' => 'La date de fin est avant la date de début.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            if (JoursOuvres::compter($this->date_debut, $this->date_fin) === 0) {
                $validator->errors()->add('date_fin', 'Ces dates ne contiennent aucun jour travaillé.');
            }
            $chevauche = Conge::where('employe_id', $this->employe_id)->where('statut', '!=', 'refuse')
                ->whereDate('date_debut', '<=', $this->date_fin)->whereDate('date_fin', '>=', $this->date_debut)->exists();
            if ($chevauche) {
                $validator->errors()->add('date_debut', 'Vous avez déjà une demande sur ces dates.');
            }
        });
    }

    public function validatedWithCalculations(): array
    {
        $d = $this->validated();

        return $d + ['nombre_jours' => JoursOuvres::compter($d['date_debut'], $d['date_fin']), 'date_demande' => now()];
    }
}
