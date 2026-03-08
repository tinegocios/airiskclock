<?php

namespace App\Commands;

use App\Models\NewsSignalModel;
use App\Models\NewsSignalRunModel;
use App\Services\NewsSignalAnalyzerService;
use App\Services\NewsSignalCollectorService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class NewsCollectDaily extends BaseCommand
{
    protected $group = 'newsletter';
    protected $name = 'news:collect';
    protected $description = 'Recolecta titulares diarios de fuentes públicas y genera resumen preliminar IA.';
    protected $usage = 'news:collect';

    public function run(array $params)
    {
        $collector = new NewsSignalCollectorService();
        $analyzer = new NewsSignalAnalyzerService();
        $signalModel = new NewsSignalModel();
        $runModel = new NewsSignalRunModel();

        $today = date('Y-m-d');
        $runId = $runModel->registerRunning('daily', $today, $today);

        CLI::write('🟡 Iniciando recolección diaria de señales...', 'yellow');

        $signals = $collector->collectForToday();

        $counts = $signalModel->saveBatchSignals($runId, $signals);
        $collectedSources = [];
        foreach ($signals as $signal) {
            $collectedSources[$signal['source_key']] = true;
        }

        $analysis = $analyzer->summarizeSignals($signals, 'daily', $today);

        $runModel->finalize($runId, [
            'status' => $analysis['success'] ? 'done' : 'done',
            'sources_count' => count($collectedSources),
            'signals_count' => count($signals),
            'period_end' => $today,
            'prompt' => $analysis['prompt'] ?? null,
            'summary' => $analysis['success'] ? $analysis['summary'] : null,
            'raw_llm_output' => isset($analysis['raw_output']) ? json_encode($analysis['raw_output'], JSON_UNESCAPED_UNICODE) : null,
        ]);

        CLI::write("✅ Recolección diaria completada. Fuente: " . count($collectedSources) . " | Señales: " . count($signals), 'green');
        CLI::write("   Guardadas: {$counts['saved']} | Actualizadas: {$counts['updated']}", 'green');

        if (!empty($analysis['summary'])) {
            CLI::write("Resumen preliminar: ");
            CLI::print($analysis['summary'] . "\n");
        }
    }
}
