<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ScienceController extends Controller
{
    public function floatSink(Classroom $classroom): Response
    {
        return $this->page($classroom, 'FloatSink', [
            'pupils' => $classroom->pupils()->get(['id', 'name']),
        ]);
    }

    public function colours(Classroom $classroom): Response
    {
        return $this->page($classroom, 'Colours');
    }

    public function plant(Classroom $classroom): Response
    {
        return $this->page($classroom, 'Plant');
    }

    public function animals(Classroom $classroom): Response
    {
        return $this->page($classroom, 'Animals');
    }

    private function page(Classroom $classroom, string $component, array $props = []): Response
    {
        Gate::authorize('manage', $classroom);

        return Inertia::render("Classrooms/Science/{$component}", [
            'classroom' => $classroom->only('id', 'name', 'emoji', 'colour'),
            ...$props,
        ]);
    }
}
