<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bulletin de Paie</title>
    <style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }
        .company-info {
            text-align: left;
            margin-bottom: 20px;
        }
        .employee-info {
            margin-bottom: 30px;
        }
        .salary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .salary-table th, .salary-table td {
            border: 1px solid #333;
            padding: 8px;
            text-align: left;
        }
        .salary-table th {
            background-color: #f0f0f0;
            font-weight: bold;
        }
        .total-row {
            font-weight: bold;
            background-color: #f9f9f9;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
    </style>
</head>
@php($euros = fn ($v) => number_format((float) $v, 2, ',', ' ') . ' €')
<body>
    <div class="header">
        <h1>Bulletin de paie</h1>
        <h2>{{ $periode['mois_nom'] }} {{ $periode['annee'] }}</h2>
        @if($bulletin->statut === 'brouillon')<strong>Brouillon, non validé</strong>@endif
    </div>

    <div class="company-info">
        <strong>{{ $entreprise['nom'] }}</strong><br>
        {{ $entreprise['adresse'] }}<br>
        {{ $entreprise['telephone'] }} {{ $entreprise['email'] }}
    </div>

    <div class="employee-info">
        <strong>{{ $employe->prenom }} {{ $employe->nom }}</strong><br>
        {{ $employe->email }}<br>
        Poste : {{ $post->titre ?? $employe->poste ?? 'non renseigné' }}<br>
        Département : {{ $department->name ?? 'non renseigné' }}
    </div>

    <table class="salary-table">
        <thead><tr><th>Désignation</th><th>Montant</th></tr></thead>
        <tbody>
            <tr><td>Salaire de base</td><td>{{ $euros($bulletin->salaire_base) }}</td></tr>
            @if($bulletin->retenue_absence > 0)
            <tr><td>Absences non payées</td><td>-{{ $euros($bulletin->retenue_absence) }}</td></tr>
            @endif
            @if($bulletin->primes > 0)
            <tr><td>Primes et heures supplémentaires</td><td>{{ $euros($bulletin->primes) }}</td></tr>
            @endif
            @if($bulletin->bonus > 0)
            <tr><td>Bonus</td><td>{{ $euros($bulletin->bonus) }}</td></tr>
            @endif
            <tr class="total-row"><td>Salaire brut</td><td>{{ $euros($salaire_brut) }}</td></tr>
            <tr><td>Cotisations sociales</td><td>-{{ $euros($bulletin->cotisations_sociales) }}</td></tr>
            <tr><td>Impôt sur le revenu</td><td>-{{ $euros($bulletin->impots) }}</td></tr>
            @if($bulletin->deductions > 0)
            <tr><td>Autres déductions</td><td>-{{ $euros($bulletin->deductions) }}</td></tr>
            @endif
            <tr class="total-row"><td>Total des retenues</td><td>-{{ $euros($total_deductions) }}</td></tr>
            @if($bulletin->remboursements > 0)
            <tr><td>Remboursements</td><td>{{ $euros($bulletin->remboursements) }}</td></tr>
            @endif
            <tr class="total-row"><td>Net à payer</td><td>{{ $euros($bulletin->salaire_net) }}</td></tr>
        </tbody>
    </table>
    <p>Heures du mois : {{ number_format($bulletin->heures_travaillees, 2, ',', ' ') }} h</p>

    <div class="footer">
        <p>Calcul simplifié, sans valeur légale. Édité le {{ now('Europe/Paris')->format('d/m/Y') }}.</p>
    </div>
</body>
</html>
