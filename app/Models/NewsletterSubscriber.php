<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsletterSubscriber extends Model
{
    public const STATUSES = ['subscribed' => 'Subscribed', 'unsubscribed' => 'Unsubscribed'];

    protected $fillable = ['email', 'status', 'language', 'source_url', 'ip'];
}
