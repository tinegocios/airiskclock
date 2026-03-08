<?php

namespace App\Models;

use CodeIgniter\Model;

class NewsletterModel extends Model
{
    protected $table = 'newsletters';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'subject',
        'frequency',
        'content_json',
        'content_html',
        'status',
        'generated_at',
    ];

    protected $useTimestamps = true;
    protected $returnType = 'array';
}
