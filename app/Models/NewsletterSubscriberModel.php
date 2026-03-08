<?php

namespace App\Models;

use CodeIgniter\Model;

class NewsletterSubscriberModel extends Model
{
    protected $table = 'newsletter_subscribers';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'name',
        'email',
        'frequency',
        'topics',
        'is_active',
        'confirmed_at',
        'unsubscribed_at',
    ];

    protected $useTimestamps = true;
    protected $returnType = 'array';
}
