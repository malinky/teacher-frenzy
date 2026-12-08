<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TidyController extends Controller
{
    public function sort(Classroom $classroom): Response
    {
        return $this->page($classroom, 'TidySort');
    }

    public function whiteboard(Classroom $classroom): Response
    {
        return $this->page($classroom, 'Whiteboard');
    }

    public function litter(Classroom $classroom): Response
    {
        return $this->page($classroom, 'Litter', [
            'best' => (int) $classroom->gameResults()->where('game', 'litter')->max('score'),
        ]);
    }

    private function page(Classroom $classroom, string $component, array $props = []): Response
    {
        Gate::authorize('manage', $classroom);

        return Inertia::render("Classrooms/{$component}", [
            'classroom' => $classroom->only('id', 'name', 'emoji', 'colour'),
            ...$props,
        ]);
    }
}
