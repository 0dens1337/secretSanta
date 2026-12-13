<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Draw extends Model
{
    protected $fillable = ['title', 'description', 'deadline'];

    protected function casts(): array
    {
        return ['deadline' => 'datetime', 'drawn_at' => 'datetime'];
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }
}
