<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class NewsSources extends BaseConfig
{
    public string $userAgent = 'Mozilla/5.0 (compatible; DevRacingBot/1.0)';
    public int $requestTimeout = 12;
    public int $maxHeadlinesPerSource = 8;
    public int $requestDelayMs = 180;

    /**
     * @var list<array{
     *   key:string,name:string,homeUrl:string,domain:string,keywords:list<string>
     * }>
     */
    public array $sources = [
        [
            'key' => 'guardian',
            'name' => 'The Guardian',
            'homeUrl' => 'https://www.theguardian.com',
            'domain' => 'theguardian.com',
            'keywords' => ['AI', 'artificial intelligence', 'machine learning', 'cyber', 'security', 'technology'],
        ],
        [
            'key' => 'bbc',
            'name' => 'BBC News',
            'homeUrl' => 'https://www.bbc.com',
            'domain' => 'www.bbc.com',
            'keywords' => ['AI', 'artificial intelligence', 'technology', 'cyber', 'defense', 'science'],
        ],
        [
            'key' => 'abc',
            'name' => 'ABC News',
            'homeUrl' => 'https://abcnews.go.com',
            'domain' => 'abcnews.go.com',
            'keywords' => ['AI', 'artificial intelligence', 'cybersecurity', 'machine learning', 'technology'],
        ],
        [
            'key' => 'cbs',
            'name' => 'CBS News',
            'homeUrl' => 'https://www.cbsnews.com',
            'domain' => 'www.cbsnews.com',
            'keywords' => ['AI', 'artificial intelligence', 'security', 'robot', 'technology', 'defense'],
        ],
    ];
}
