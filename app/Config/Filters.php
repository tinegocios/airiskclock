<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Filters extends BaseConfig
{
    public array $aliases = [
        'csrf' => \CodeIgniter\Filters\CSRF::class,
        'toolbar' => \CodeIgniter\Filters\DebugToolbar::class,
        'secureheaders' => \App\Filters\SecureHeadersFilter::class,
        'throttle' => \App\Filters\ThrottleFilter::class,
    ];

    public array $globals = [
        'before' => [
        ],
        'after' => [
            'secureheaders',
        ],
    ];
}
