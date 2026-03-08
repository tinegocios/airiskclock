<?php

namespace App\Models;

use CodeIgniter\Model;

class NewsSignalRunModel extends Model
{
    protected $table = 'news_signal_runs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'run_type',
        'period_start',
        'period_end',
        'status',
        'sources_count',
        'signals_count',
        'prompt',
        'summary',
        'raw_llm_output',
    ];

    public function registerRunning(string $runType, string $periodStart, string $periodEnd = null): int
    {
        $this->insert([
            'run_type' => $runType,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'status' => 'running',
            'sources_count' => 0,
            'signals_count' => 0,
        ]);

        return (int) $this->getInsertID();
    }

    public function finalize(int $runId, array $data): void
    {
        $this->update($runId, [
            'status' => $data['status'] ?? 'done',
            'sources_count' => $data['sources_count'] ?? 0,
            'signals_count' => $data['signals_count'] ?? 0,
            'prompt' => $data['prompt'] ?? null,
            'summary' => $data['summary'] ?? null,
            'raw_llm_output' => $data['raw_llm_output'] ?? null,
            'period_end' => $data['period_end'] ?? null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
