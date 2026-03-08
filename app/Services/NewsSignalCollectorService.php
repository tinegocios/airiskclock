<?php

namespace App\Services;

use Config\NewsSources;

class NewsSignalCollectorService
{
    private array $sources;
    private int $maxHeadlinesPerSource;
    private int $requestTimeout;
    private int $delayMs;
    private string $userAgent;

    public function __construct()
    {
        /** @var NewsSources $config */
        $config = config(NewsSources::class);

        $this->sources = $config->sources;
        $this->maxHeadlinesPerSource = (int) $config->maxHeadlinesPerSource;
        $this->requestTimeout = (int) $config->requestTimeout;
        $this->delayMs = (int) $config->requestDelayMs;
        $this->userAgent = (string) $config->userAgent;
    }

    public function collectForToday(): array
    {
        $signals = [];
        $collectedAt = date('Y-m-d');

        foreach ($this->sources as $source) {
            $sourceSignals = $this->collectFromSource($source);
            foreach ($sourceSignals as &$signal) {
                $signal['collected_on'] = $collectedAt;
                $signal['run_id'] = null;
            }
            unset($signal);

            $signals = array_merge($signals, $sourceSignals);

            if ($this->delayMs > 0) {
                usleep($this->delayMs * 1000);
            }
        }

        return $signals;
    }

    public function collectFromSource(array $source): array
    {
        $homeHtml = $this->fetchHomePage($source['homeUrl']);
        if ($homeHtml === '') {
            return [];
        }

        $titles = $this->extractHeadlines($homeHtml, $source);
        $top = array_slice($titles, 0, $this->maxHeadlinesPerSource);

        return array_map(function (array $headline) use ($source) {
            $headline['source_key'] = $source['key'];
            $headline['source_name'] = $source['name'];
            $headline['headline_date'] = null;
            $headline['relevance_score'] = $this->scoreHeadline($headline['headline_title'], $source);
            $headline['raw_data'] = [
                'source' => $source,
                'title' => $headline['headline_title'],
                'url' => $headline['headline_url'],
                'collected_at' => date('Y-m-d H:i:s'),
            ];

            return $headline;
        }, $top);
    }

    private function fetchHomePage(string $url): string
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $this->requestTimeout,
                'header' => "User-Agent: {$this->userAgent}\r\n",
            ],
        ]);

        $html = @file_get_contents($url, false, $context);
        return $html === false ? '' : (string) $html;
    }

    private function extractHeadlines(string $html, array $source): array
    {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($document);
        $anchors = $xpath->query('//a');
        $domain = parse_url((string) $source['homeUrl'], PHP_URL_HOST);

        $result = [];
        $seen = [];
        $keywords = $source['keywords'] ?? [];

        if (!$anchors instanceof \DOMNodeList) {
            return [];
        }

        foreach ($anchors as $anchor) {
            $title = trim((string) $anchor->textContent);
            $href = (string) $anchor->getAttribute('href');

            if ($title === '' || strlen($title) < 35) {
                continue;
            }

            if ($href === '' || stripos($href, 'javascript:') === 0 || str_starts_with($href, '#')) {
                continue;
            }

            $normalized = $this->normalizeUrl($href, (string) $source['homeUrl']);
            $parsed = parse_url($normalized);
            if (!$parsed || empty($parsed['host'])) {
                continue;
            }

            if ($domain !== null && str_ends_with($parsed['host'], $domain) === false) {
                continue;
            }

            if (stripos($normalized, 'javascript:void') !== false) {
                continue;
            }

            if (!$this->containsKeyword($title, $keywords)) {
                continue;
            }

            $hash = md5($normalized);
            if (isset($seen[$hash])) {
                continue;
            }

            $seen[$hash] = true;
            $result[] = [
                'headline_title' => $title,
                'headline_url' => $normalized,
            ];

            if (count($result) >= $this->maxHeadlinesPerSource * 3) {
                break;
            }
        }

        if ($result === []) {
            $result = $this->extractByHeadingFallback($document, $source);
        }

        return array_values($result);
    }

    private function extractByHeadingFallback(\DOMDocument $document, array $source): array
    {
        $xpath = new \DOMXPath($document);
        $nodes = $xpath->query('//h1 | //h2 | //h3');
        if (!$nodes instanceof \DOMNodeList) {
            return [];
        }

        $result = [];
        $seen = [];
        $domain = parse_url((string) $source['homeUrl'], PHP_URL_HOST);
        $keywords = $source['keywords'] ?? [];

        foreach ($nodes as $node) {
            $title = trim((string) $node->textContent);
            if ($title === '' || strlen($title) < 35) {
                continue;
            }

            if (!$this->containsKeyword($title, $keywords)) {
                continue;
            }

            $anchor = $this->closestAnchor($node);
            if (!$anchor) {
                continue;
            }

            $href = $this->normalizeUrl($anchor->getAttribute('href'), (string) $source['homeUrl']);
            $parsed = parse_url($href);
            if (!$parsed || empty($parsed['host']) || str_ends_with($parsed['host'], (string) $domain) === false) {
                continue;
            }

            $hash = md5($href);
            if (isset($seen[$hash])) {
                continue;
            }
            $seen[$hash] = true;

            $result[] = [
                'headline_title' => $title,
                'headline_url' => $href,
            ];

            if (count($result) >= $this->maxHeadlinesPerSource) {
                break;
            }
        }

        return $result;
    }

    private function normalizeUrl(string $url, string $baseUrl): string
    {
        if (stripos($url, 'http://') === 0 || stripos($url, 'https://') === 0) {
            return $url;
        }

        if (str_starts_with($url, '//')) {
            return 'https:' . $url;
        }

        $base = rtrim($baseUrl, '/');
        return $base . '/' . ltrim($url, '/');
    }

    private function containsKeyword(string $title, array $keywords): bool
    {
        $lower = mb_strtolower($title, 'UTF-8');
        foreach ($keywords as $keyword) {
            if ($keyword === '') {
                continue;
            }

            if (str_contains($lower, mb_strtolower((string) $keyword, 'UTF-8'))) {
                return true;
            }
        }

        return false;
    }

    private function closestAnchor(\DOMElement $node): ?\DOMElement
    {
        $current = $node;
        while ($current !== null) {
            $parent = $current->parentNode;
            if (!$parent instanceof \DOMElement) {
                break;
            }

            foreach ($parent->getElementsByTagName('a') as $anchor) {
                if ($anchor instanceof \DOMElement && $anchor->getAttribute('href') !== '') {
                    return $anchor;
                }
            }

            if ($parent->parentNode instanceof \DOMElement) {
                $current = $parent->parentNode;
                continue;
            }

            break;
        }

        return null;
    }

    private function scoreHeadline(string $title, array $source): int
    {
        $highValue = ['autonomous', 'military', 'critical', 'infrastructure', 'nuclear', 'grid', 'water', 'energy', 'finance', 'attack', 'hack', 'biological'];
        $score = 40;
        $lower = mb_strtolower($title, 'UTF-8');

        foreach ($highValue as $token) {
            if (str_contains($lower, $token)) {
                $score += 10;
            }
        }

        $score += min(count($source['keywords'] ?? []), 3);

        if ($score > 100) {
            $score = 100;
        }

        return $score;
    }
}
