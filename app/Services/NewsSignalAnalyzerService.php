<?php

namespace App\Services;

use Config\NewsAi;

class NewsSignalAnalyzerService
{
    private string $editorialTouchPrompt;

    public function __construct()
    {
        $this->editorialTouchPrompt = trim((string) env('news.ai.editorial_touch', ''));
    }

    public function buildPrompt(array $signals, string $mode, string $period): string
    {
        /** @var NewsAi $config */
        $config = config(NewsAi::class);
        $template = $mode === 'weekly' ? $config->weeklyPromptTemplate : $config->dailyPromptTemplate;

        if ($mode === 'index') {
            $template = $config->indexEntryPromptTemplate;
        }

        $preparedSignals = [];
        foreach ($signals as $signal) {
            $preparedSignals[] = [
                'source' => $signal['source_name'] ?? 'unknown',
                'title' => $signal['headline_title'] ?? '',
                'url' => $signal['headline_url'] ?? '',
                'score' => (int) ($signal['relevance_score'] ?? 0),
            ];
        }

        $replacement = [
            '{period}' => $period,
            '{signal_count}' => (string) count($preparedSignals),
            '{signals_json}' => json_encode(array_slice($preparedSignals, 0, 80), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ];

        $prompt = str_replace(array_keys($replacement), array_values($replacement), $template);
        if ($this->editorialTouchPrompt !== '') {
            $prompt .= "\n\nToque editorial del equipo:\n" . $this->editorialTouchPrompt;
        }

        return $prompt;
    }

    public function summarizeSignals(array $signals, string $mode, string $period): array
    {
        $prompt = $this->buildPrompt($signals, $mode, $period);
        $enabled = $this->isAiEnabled();

        if (!$enabled) {
            return [
                'success' => false,
                'provider' => 'fallback',
                'prompt' => $prompt,
                'summary' => $this->fallbackSummary($signals),
                'raw_output' => null,
            ];
        }

        $endpoint = env('news.ai.endpoint');
        $token = env('news.ai.token');
        $model = env('news.ai.model') ?: 'gpt-4o-mini';

        $payload = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Eres un asistente experto en análisis de riesgo tecnológico. Responde en JSON según la plantilla del prompt del usuario.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ],
            'temperature' => 0.2,
        ];

        $curl = curl_init($endpoint);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => (int) (env('news.ai.timeout') ?: 30),
        ]);

        $raw = curl_exec($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($raw === false || $httpCode < 200 || $httpCode >= 300 || $curlError !== '') {
            return [
                'success' => false,
                'provider' => 'llm',
                'prompt' => $prompt,
                'summary' => null,
                'raw_output' => $raw,
                'error' => $curlError ?: "HTTP {$httpCode}",
            ];
        }

        $decoded = json_decode((string) $raw, true);
        $content = $decoded['choices'][0]['message']['content'] ?? null;
        $parsed = $this->parseAnalysisJson((string) $content);

        return [
            'success' => true,
            'provider' => 'llm',
            'prompt' => $prompt,
            'summary' => $content,
            'raw_output' => $raw,
            'analysis_json' => $parsed,
        ];
    }

    private function isAiEnabled(): bool
    {
        return (bool) env('news.ai.endpoint') && (bool) env('news.ai.token');
    }

    private function fallbackSummary(array $signals): string
    {
        if (count($signals) === 0) {
            return 'No se capturaron señales nuevas para el periodo.';
        }

        $items = array_slice($signals, 0, 8);
        $lines = ['Resumen fallback (sin LLM):', ''];

        foreach ($items as $index => $signal) {
            $source = $signal['source_name'] ?? 'fuente desconocida';
            $title = $signal['headline_title'] ?? 'sin título';
            $lines[] = sprintf('%d. [%s] %s', $index + 1, $source, $title);
        }

        return implode("\n", $lines);
    }

    public function parseAnalysisJson(?string $response): ?array
    {
        if ($response === null || $response === '') {
            return null;
        }

        $trimmed = trim($response);
        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```[a-zA-Z]*\s*/', '', $trimmed);
            $trimmed = preg_replace('/\s*```$/', '', $trimmed);
            $trimmed = trim((string) $trimmed);
        }

        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $first = strpos($trimmed, '{');
        $last = strrpos($trimmed, '}');
        if ($first !== false && $last !== false && $last > $first) {
            $candidate = substr($trimmed, $first, $last - $first + 1);
            $decoded = json_decode($candidate, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    public function buildEntriesOnlyPrompt(array $signals, string $period): string
    {
        return $this->buildPrompt($signals, 'index', $period);
    }
}
