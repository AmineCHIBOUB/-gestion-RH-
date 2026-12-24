<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogController extends Controller
{
    private const LIMITE = 1000;
    /** Seule la fin du fichier est lue, il peut être très gros. */
    private const TAILLE_LUE = 2 * 1024 * 1024;

    public function system(Request $request): JsonResponse
    {
        return response()->json($this->systeme($request));
    }

    public function audit(Request $request): JsonResponse
    {
        return response()->json($this->actions($request));
    }

    public function exportSystem(Request $request): StreamedResponse
    {
        return $this->csv('logs-systeme.csv', ['timestamp', 'level', 'service', 'message'], $this->systeme($request));
    }

    public function exportAudit(Request $request): StreamedResponse
    {
        return $this->csv('logs-audit.csv', ['timestamp', 'user', 'action', 'resource', 'details', 'ipAddress'], $this->actions($request));
    }

    private function actions(Request $request): Collection
    {
        [$debut, $fin] = $this->periode($request);

        return AuditLog::query()
            ->when($debut, fn ($q) => $q->where('created_at', '>=', $debut))
            ->when($fin, fn ($q) => $q->where('created_at', '<=', $fin))
            ->when($request->input('user'), fn ($q, $nom) => $q->where('user_name', 'like', "%$nom%"))
            ->when($request->input('action'), fn ($q, $action) => $q->where('action', $action))
            ->when($request->input('resource'), fn ($q, $resource) => $q->where('resource', $resource))
            ->latest('id')->limit(self::LIMITE)->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'user' => $log->user_name,
                'action' => $log->action,
                'resource' => $log->resource,
                'details' => $log->details,
                'ipAddress' => $log->ip_address,
                'timestamp' => $log->created_at->toIso8601String(),
            ]);
    }

    private function systeme(Request $request): Collection
    {
        [$debut, $fin] = $this->periode($request);
        $niveau = strtolower((string) $request->input('level'));
        $service = strtolower((string) $request->input('service'));

        return $this->lireFichier()
            ->filter(fn (array $log) => (!$debut || $log['date']->gte($debut))
                && (!$fin || $log['date']->lte($fin))
                && ($niveau === '' || $log['level'] === $niveau)
                && ($service === '' || str_contains($log['service'], $service)))
            ->reverse()->take(self::LIMITE)->values()
            ->map(fn (array $log, int $i) => [
                'id' => $i + 1,
                'level' => $log['level'],
                'service' => $log['service'],
                'message' => $log['message'],
                'timestamp' => $log['date']->toIso8601String(),
            ]);
    }

    /** Une entrée commence par « [date] environnement.NIVEAU: message ». */
    private function lireFichier(): Collection
    {
        $chemin = config('logging.channels.single.path');
        if (!is_file($chemin)) {
            return collect();
        }

        $contenu = file_get_contents($chemin, offset: max(0, filesize($chemin) - self::TAILLE_LUE));
        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] ([\w-]+)\.([A-Z]+): (.*)$/m', $contenu, $lignes, PREG_SET_ORDER);

        return collect($lignes)->map(fn (array $l) => [
            'date' => Carbon::parse($l[1]),
            'service' => strtolower($l[2]),
            'level' => strtolower($l[3]),
            // Sans le contexte technique (chemins, trace) ajouté après le message
            'message' => mb_substr(mb_scrub(preg_replace('/ \{".*$/', '', $l[4])), 0, 500),
        ]);
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    private function periode(Request $request): array
    {
        $request->validate(['dateFrom' => 'nullable|date', 'dateTo' => 'nullable|date']);
        $jour = fn (?string $date) => $date ? Carbon::parse($date)->setTimezone(config('app.timezone')) : null;

        // L'interface envoie minuit, heure locale : la journée de fin est incluse en entier
        return [$jour($request->input('dateFrom')), $jour($request->input('dateTo'))?->addDay()->subSecond()];
    }

    private function csv(string $nom, array $colonnes, Collection $lignes): StreamedResponse
    {
        return response()->streamDownload(function () use ($colonnes, $lignes) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF"); // accents corrects dans Excel
            fputcsv($sortie, $colonnes, ';', '"', '');
            foreach ($lignes as $ligne) {
                fputcsv($sortie, array_map(function ($colonne) use ($ligne) {
                    $valeur = (string) ($ligne[$colonne] ?? '');
                    // Évite qu'Excel exécute une valeur comme une formule
                    return preg_match('/^[=+\-@\t\r]/', $valeur) ? "'" . $valeur : $valeur;
                }, $colonnes), ';', '"', '');
            }
            fclose($sortie);
        }, $nom, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
