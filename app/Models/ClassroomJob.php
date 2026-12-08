<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassroomJob extends Model
{
    public const EMOJIS = ['🌱', '🧽', '📚', '🚪', '🗑️', '✏️', '🍎', '💡', '🐹', '🎨', '🧹', '📝', '🔔', '🪟', '🥛', '⚽'];

    public const STARTERS = [
        ['🌱', 'Plant waterer'],
        ['🧽', 'Board cleaner'],
        ['📚', 'Book monitor'],
        ['🚪', 'Line leader'],
        ['🗑️', 'Bin monitor'],
        ['✏️', 'Pencil sharpener'],
        ['🍎', 'Fruit helper'],
        ['💡', 'Lights monitor'],
    ];

    protected $fillable = ['name', 'emoji', 'pupil_id', 'done_on'];

    protected function casts(): array
    {
        return ['done_on' => 'date'];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function pupil(): BelongsTo
    {
        return $this->belongsTo(Pupil::class);
    }

    public function isDoneToday(): bool
    {
        return $this->done_on?->isToday() ?? false;
    }
}
