<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Classroom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public function show(Classroom $classroom): Response
    {
        Gate::authorize('manage', $classroom);

        $attendances = Attendance::where('classroom_id', $classroom->id)
            ->whereDate('date', '>=', today()->subDays(13))
            ->get();

        return Inertia::render('Classrooms/Register', [
            'classroom' => $classroom->only('id', 'name', 'emoji', 'colour'),
            'pupils' => $classroom->pupils()->get(['id', 'name']),
            'today' => $attendances
                ->filter(fn ($a) => $a->date->isToday())
                ->mapWithKeys(fn ($a) => [$a->pupil_id => $a->present]),
            'history' => $attendances
                ->reject(fn ($a) => $a->date->isToday())
                ->groupBy(fn ($a) => $a->date->toDateString())
                ->map(fn ($day, $date) => [
                    'date' => $date,
                    'here' => $day->where('present', true)->count(),
                    'away' => $day->where('present', false)->count(),
                ])
                ->sortKeysDesc()
                ->values(),
        ]);
    }

    public function store(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $pupilIds = $classroom->pupils()->pluck('id');

        $data = $request->validate([
            'present' => ['array'],
            'present.*' => ['integer', Rule::in($pupilIds)],
        ]);

        $present = collect($data['present'] ?? []);

        Attendance::upsert(
            $pupilIds->map(fn ($id) => [
                'classroom_id' => $classroom->id,
                'pupil_id' => $id,
                'date' => today()->toDateString(),
                'present' => $present->contains($id),
                'created_at' => now(),
                'updated_at' => now(),
            ])->all(),
            ['pupil_id', 'date'],
            ['present', 'updated_at'],
        );

        return back()->with('success', 'Register done!');
    }
}
