<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    use HasFactory;

    public const EMOJIS = ['🐼', '🦁', '🐯', '🐸', '🦊', '🐰', '🐨', '🐵', '🦄', '🐙', '🦋', '🐝', '🐢', '🐬', '🦉', '🐧', '🐘', '🦒', '🐻', '🐱', '🐶', '🐭', '🐹', '🦀'];

    public const COLOURS = ['pink', 'purple', 'sky', 'emerald', 'amber', 'orange', 'rose', 'teal'];

    protected $fillable = ['name', 'emoji', 'colour'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pupils(): HasMany
    {
        return $this->hasMany(Pupil::class)->orderBy('name');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(ClassroomJob::class)->orderBy('id');
    }

    public function gameResults(): HasMany
    {
        return $this->hasMany(GameResult::class);
    }
}
