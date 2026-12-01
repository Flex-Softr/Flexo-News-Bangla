<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PushCampaign extends Model
{
    protected $fillable = ['article_id', 'title', 'body', 'url', 'image', 'is_test', 'status', 'total', 'sent', 'failed', 'cursor', 'finished_at'];

    protected function casts(): array
    {
        return ['is_test' => 'boolean', 'finished_at' => 'datetime'];
    }
}
