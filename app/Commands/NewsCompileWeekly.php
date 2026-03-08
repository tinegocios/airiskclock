<?php

namespace App\Commands;

use App\Models\NewsSignalModel;
use App\Models\NewsSignalRunModel;
use App\Models\NewsletterModel;
use App\Services\NewsSignalAnalyzerService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class NewsCompileWeekly extends BaseCommand
{
    protected $group = 'newsletter';
    protected $name = 'news:compile-weekly';
    protected $description = 'Compila un resumen semanal de señales acumuladas durante 7 días.';
    protected $usage = 'news:compile-weekly';

    public function run(array $params)
    {
        $signalModel = new NewsSignalModel();
        $runModel = new NewsSignalRunModel();
        $newsletterModel = new NewsletterModel();
        $analyzer = new NewsSignalAnalyzerService();

        $to = date('Y-m-d');
        $from = date('Y-m-d', strtotime('-6 days'));
        $signals = $signalModel->findByCollectedRange($from, $to);
        $sourceCount = $this->countSources($signals);

        $runId = $runModel->registerRunning('weekly', $from, $to);

        if (count($signals) === 0) {
            CLI::write("⚠️ No hay señales para compilar entre {$from} y {$to}.", 'yellow');
            $runModel->finalize($runId, [
                'status' => 'done',
                'sources_count' => 0,
                'signals_count' => 0,
                'period_end' => $to,
                'prompt' => null,
                'summary' => 'No se encontraron señales en el rango semanal.',
                'raw_llm_output' => null,
            ]);

            CLI::write("⚪ No hay señales para compilar semanalmente; se deja edición fallback informativa.", 'yellow');
            return;
        }

        $analysis = $analyzer->summarizeSignals($signals, 'weekly', $from . ' a ' . $to);
        $newsletterPayload = $this->buildWeeklyNewsletterPayload($analysis, $signals, $from, $to);
        $newsletterModel->insert($newsletterPayload);
        $newsletterId = (int) $newsletterModel->getInsertID();

        $runModel->finalize($runId, [
            'status' => $analysis['success'] ? 'done' : 'error',
            'sources_count' => $sourceCount,
            'signals_count' => count($signals),
            'period_end' => $to,
            'prompt' => $analysis['prompt'] ?? null,
            'summary' => $analysis['success'] ? $analysis['summary'] : null,
            'raw_llm_output' => isset($analysis['analysis_json']) ? json_encode($analysis['analysis_json'], JSON_UNESCAPED_UNICODE) : null,
        ]);

        CLI::write("✅ Resumen semanal compilado. Periodo: {$from} al {$to} | Señales: " . count($signals), 'green');
        $runStatusRow = $runModel->select('status')->where('id', $runId)->first();
        $runStatus = is_array($runStatusRow) && isset($runStatusRow['status']) ? $runStatusRow['status'] : 'done';
        CLI::write("📨 Newsletter semanal guardada (ID {$newsletterId}, fuente {$sourceCount}, estado: {$runStatus}).", 'green');

        if (!empty($analysis['summary'])) {
            CLI::write("Resumen semanal IA: ");
            CLI::print($analysis['summary'] . "\n");
        }
    }

    private function buildWeeklyNewsletterPayload(array $analysis, array $signals, string $from, string $to): array
    {
        $parsed = is_array($analysis['analysis_json'] ?? null) ? $analysis['analysis_json'] : [];
        $entries = $this->toEntries($parsed, $signals);
        $summary = $this->toSummary($analysis, $parsed);
        $indexScore = $this->toIndexScore($parsed);
        $sectorScores = $this->toSectorScores($parsed);
        $recommendations = $this->toRecommendations($parsed);

        $rawSignals = [];
        foreach (array_slice($signals, 0, 5) as $signal) {
            $rawSignals[] = [
                'source' => $signal['source_name'] ?? 'medio',
                'title' => $signal['headline_title'] ?? 'Sin título',
                'url' => $signal['headline_url'] ?? '',
            ];
        }

        return [
            'subject' => $this->buildWeeklySubject($from, $to, $indexScore),
            'frequency' => 'weekly',
            'content_json' => json_encode([
                'period' => "{$from} a {$to}",
                'index_score' => $indexScore,
                'sector_scores' => $sectorScores,
                'entries' => $entries,
                'summary' => $summary,
                'recommendations' => $recommendations,
                'top_signals' => $rawSignals,
            ], JSON_UNESCAPED_UNICODE),
            'content_html' => $this->buildWeeklyNewsletterHtml($entries, $indexScore, $sectorScores, $summary, $recommendations, $from, $to, $rawSignals),
            'status' => 'sent',
            'generated_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function buildWeeklySubject(string $from, string $to, array $indexScore): string
    {
        $overall = (int) ($indexScore['overall'] ?? 0);
        return sprintf('AI Catastrophic Risk Index — Semanal (%s a %s) — Riesgo %s', $from, $to, $overall);
    }

    private function buildWeeklyNewsletterHtml(array $entries, array $indexScore, array $sectorScores, string $summary, array $recommendations, string $from, string $to, array $rawSignals): string
    {
        $html = '<div class="newsletter-preview">';
        $html .= '<p><strong>Periodo:</strong> ' . $this->escapeHtml($from) . ' a ' . $this->escapeHtml($to) . '</p>';
        $html .= '<p><strong>Índice global:</strong> ' . $this->escapeHtml((string) ($indexScore['overall'] ?? 0)) . '</p>';
        $html .= '<p><strong>Tendencia:</strong> ' . $this->escapeHtml((string) ($indexScore['trend_vs_prev'] ?? 'estable')) . '</p>';
        $html .= '<p>' . $this->escapeHtml($summary) . '</p>';

        $html .= '<h5>Escenarios detectados</h5>';
        foreach ($entries as $entry) {
            $title = $this->escapeHtml((string) ($entry['titulo'] ?? 'Sin título'));
            $sector = $this->escapeHtml((string) ($entry['sector'] ?? 'general'));
            $severity = (int) ($entry['severidad'] ?? 0);
            $desc = $this->escapeHtml((string) ($entry['descripcion'] ?? 'Sin descripción'));
            $reco = $this->escapeHtml((string) ($entry['recomendacion'] ?? ''));

            $html .= '<article class="mb-4 border-bottom pb-3">';
            $html .= "<h6>{$title} <small class=\"text-muted\">[{$sector}]</small> <span class=\"badge text-bg-danger\">{$severity}</span></h6>";
            $html .= "<p>{$desc}</p>";
            $html .= "<p class=\"small\"><strong>Recomendación:</strong> {$reco}</p>";
            $html .= '</article>';
        }

        if ($sectorScores !== []) {
            $html .= '<h5>Puntaje por sector</h5><ul class="small">';
            foreach ($sectorScores as $sectorScore) {
                $sector = $this->escapeHtml((string) ($sectorScore['sector'] ?? ''));
                $score = (int) ($sectorScore['score'] ?? 0);
                $html .= "<li>{$sector}: <strong>{$score}</strong></li>";
            }
            $html .= '</ul>';
        }

        $html .= '<h5>Recomendaciones</h5><ul class="small">';
        foreach ($recommendations as $rec) {
            $html .= '<li>' . $this->escapeHtml((string) $rec) . '</li>';
        }
        $html .= '</ul>';

        $html .= '<h5>Señales usadas</h5><ul class="small">';
        foreach ($rawSignals as $signal) {
            $source = $this->escapeHtml((string) ($signal['source'] ?? ''));
            $title = $this->escapeHtml((string) ($signal['title'] ?? ''));
            $url = $this->escapeHtml((string) ($signal['url'] ?? ''));
            $link = $url !== '' ? " <a href=\"{$url}\" target=\"_blank\">ver</a>" : '';
            $html .= "<li>{$source}: {$title}{$link}</li>";
        }
        $html .= '</ul>';

        $html .= '</div>';
        return $html;
    }

    private function toEntries(array $parsed, array $signals): array
    {
        if (isset($parsed['entries']) && is_array($parsed['entries']) && $parsed['entries'] !== []) {
            return array_slice($parsed['entries'], 0, 6);
        }

        $entries = [];
        $signals = array_slice($signals, 0, 5);
        foreach ($signals as $signal) {
            $entries[] = [
                'titulo' => (string) ($signal['source_name'] ?? 'Medio'),
                'sector' => 'incidentes',
                'severidad' => 2,
                'descripcion' => (string) ($signal['headline_title'] ?? 'Sin descripción'),
                'evidencia' => [],
                'recomendacion' => 'Revisar la señal y activar monitoreo de impacto en sistemas críticos.',
            ];
        }

        return $entries;
    }

    private function toSummary(array $analysis, array $parsed): string
    {
        if (isset($parsed['resumen_general']) && is_string($parsed['resumen_general']) && trim($parsed['resumen_general']) !== '') {
            return $parsed['resumen_general'];
        }

        return (string) ($analysis['summary'] ?: 'Resumen semanal consolidado desde señales capturadas.');
    }

    private function toIndexScore(array $parsed): array
    {
        if (isset($parsed['index_score']) && is_array($parsed['index_score'])) {
            return $parsed['index_score'];
        }

        return ['overall' => 45, 'trend_vs_prev' => 'estable', 'delta' => 0];
    }

    private function toSectorScores(array $parsed): array
    {
        if (isset($parsed['sector_scores']) && is_array($parsed['sector_scores'])) {
            return $parsed['sector_scores'];
        }

        return [
            ['sector' => 'capacidad_de_modelos', 'score' => 40],
            ['sector' => 'infraestructura_critica', 'score' => 40],
            ['sector' => 'militarizacion', 'score' => 40],
            ['sector' => 'incidentes', 'score' => 40],
            ['sector' => 'concentracion_y_soberania', 'score' => 40],
            ['sector' => 'gobernanza', 'score' => 40],
        ];
    }

    private function toRecommendations(array $parsed): array
    {
        $rec = [
            (string) ($parsed['recomendaciones_publico'] ?? ''),
            (string) ($parsed['recomendaciones_gobierno'] ?? ''),
            (string) ($parsed['recomendaciones_empresas'] ?? ''),
            (string) ($parsed['recomendaciones_desarrolladores'] ?? ''),
            'Mantener una práctica semanal de revisión de señales técnicas, regulatorias y de conectividad crítica.',
        ];

        $cleaned = [];
        foreach ($rec as $item) {
            $item = trim($item);
            if ($item !== '') {
                $cleaned[] = $item;
            }
        }

        return $cleaned === [] ? ['Mantener monitoreo continuo de las señales de riesgo.'] : $cleaned;
    }

    private function countSources(array $signals): int
    {
        $sourceSet = [];
        foreach ($signals as $signal) {
            $source = (string) ($signal['source_key'] ?? $signal['source_name'] ?? '');
            if ($source !== '') {
                $sourceSet[$source] = true;
            }
        }

        return count($sourceSet);
    }

    private function escapeHtml(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
