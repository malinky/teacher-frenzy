<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = ['classroom_id', 'pupil_id', 'date', 'present'];

    protected function casts(): array
    {
        return ['date' => 'date', 'present' => 'boolean'];
    }

    public function pupil(): BelongsTo
    {
        return $this->belongsTo(Pupil::class);
    }
}
