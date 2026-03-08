<?php

namespace App\Models;

use CodeIgniter\Model;

class NewsSignalModel extends Model
{
    protected $table = 'news_signals';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'run_id',
        'source_key',
        'source_name',
        'headline_title',
        'headline_url',
        'headline_date',
        'collected_on',
        'status',
        'relevance_score',
        'raw_data',
    ];

    public function upsertByUrl(array $payload): bool
    {
        $existing = $this->where('headline_url', $payload['headline_url'])->first();
        if ($existing) {
            $payload['id'] = $existing['id'];
            return (bool) $this->save($payload);
        }

        return (bool) $this->insert($payload);
    }

    public function saveBatchSignals(int $runId, array $signals): array
    {
        $saved = 0;
        $updated = 0;

        foreach ($signals as $signal) {
            $payload = [
                'run_id' => $runId,
                'source_key' => $signal['source_key'],
                'source_name' => $signal['source_name'],
                'headline_title' => $signal['headline_title'],
                'headline_url' => $signal['headline_url'],
                'headline_date' => $signal['headline_date'] ?? null,
                'collected_on' => $signal['collected_on'],
                'status' => 'captured',
                'relevance_score' => $signal['relevance_score'],
                'raw_data' => json_encode($signal['raw_data'] ?? [], JSON_UNESCAPED_UNICODE),
            ];

            $signalResult = $this->where('headline_url', $signal['headline_url'])->first();
            if ($signalResult) {
                $this->where('id', $signalResult['id'])->set($payload)->update();
                $updated++;
                continue;
            }

            $this->insert($payload);
            $saved++;
        }

        return [
            'saved' => $saved,
            'updated' => $updated,
        ];
    }

    public function findByCollectedRange(string $from, string $to): array
    {
        return $this->where('collected_on >=', $from)
            ->where('collected_on <=', $to)
            ->orderBy('collected_on', 'DESC')
            ->findAll();
    }
}
