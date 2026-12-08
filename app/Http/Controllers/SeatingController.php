<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SeatingController extends Controller
{
    public function show(Classroom $classroom): Response
    {
        Gate::authorize('manage', $classroom);

        return Inertia::render('Classrooms/Seating', [
            'classroom' => $classroom->only('id', 'name', 'emoji', 'colour'),
            'pupils' => $classroom->pupils()->get(['id', 'name', 'seat']),
        ]);
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $pupilIds = $classroom->pupils()->pluck('id');

        $data = $request->validate([
            'seats' => ['present', 'array'],
            'seats.*.id' => ['required', 'integer', Rule::in($pupilIds)],
            'seats.*.seat' => ['nullable', 'integer', 'min:0', 'max:99', 'distinct'],
        ]);

        $seats = collect($data['seats'])->keyBy('id');

        $classroom->pupils()->get()->each(function ($pupil) use ($seats) {
            $pupil->update(['seat' => $seats[$pupil->id]['seat'] ?? null]);
        });

        return back()->with('success', 'Seating plan saved!');
    }
}
