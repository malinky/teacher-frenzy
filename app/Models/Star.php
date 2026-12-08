<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Star extends Model
{
    protected $fillable = ['reason'];

    public function pupil(): BelongsTo
    {
        return $this->belongsTo(Pupil::class);
    }
}
