<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Pupil;
use App\Models\Star;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StarController extends Controller
{
    public function index(Classroom $classroom): Response
    {
        Gate::authorize('manage', $classroom);

        $pupils = $classroom->pupils()
            ->withCount('stars')
            ->withCount(['stars as week_count' => fn ($q) => $q->where('created_at', '>=', now()->subDays(7))])
            ->get(['id', 'name']);

        $topWeek = $pupils->max('week_count');

        return Inertia::render('Classrooms/Stars', [
            'classroom' => $classroom->only('id', 'name', 'emoji', 'colour'),
            'pupils' => $pupils,
            'starOfTheWeek' => $topWeek > 0 ? $pupils->where('week_count', $topWeek)->pluck('id')->values() : [],
            'recent' => Star::with('pupil:id,name')
                ->whereIn('pupil_id', $pupils->pluck('id'))
                ->latest('id')
                ->take(8)
                ->get(['id', 'pupil_id', 'reason', 'created_at']),
        ]);
    }

    public function store(Request $request, Pupil $pupil): RedirectResponse
    {
        Gate::authorize('manage', $pupil->classroom);

        $pupil->stars()->create($request->validate([
            'reason' => ['nullable', 'string', 'max:50'],
        ]));

        return back();
    }

    public function destroy(Star $star): RedirectResponse
    {
        Gate::authorize('manage', $star->pupil->classroom);

        $star->delete();

        return back();
    }
}
