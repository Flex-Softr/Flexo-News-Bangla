<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    public const MAX_DEPTH = 2; // 0 = menu, 1 = sub-menu, 2 = nested sub-menu

    protected $fillable = ['parent_id', 'type', 'ref_id', 'label', 'url', 'new_tab', 'is_active', 'position'];

    protected function casts(): array
    {
        return ['new_tab' => 'boolean', 'is_active' => 'boolean'];
    }
}
