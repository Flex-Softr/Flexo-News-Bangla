<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'path', 'format'])]
class CustomFont extends Model
{
    /** Setting value used in the font dropdowns, e.g. "custom-3". */
    public function key(): string
    {
        return 'custom-'.$this->id;
    }

    /** CSS family name, unique per upload so two fonts can never clash. */
    public function family(): string
    {
        return 'CF'.$this->id.' '.preg_replace('/[^\p{L}\p{N} ]/u', '', $this->name);
    }
}
