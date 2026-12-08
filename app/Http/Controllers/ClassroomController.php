<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Star;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClassroomController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Dashboard', [
            'classrooms' => $request->user()->classrooms()
                ->withCount('pupils')
                ->latest()
                ->get(['id', 'name', 'emoji', 'colour']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Classrooms/Create', $this->options());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $classroom = $request->user()->classrooms()->create($data);
        $classroom->pupils()->createMany(
            collect($data['pupils'] ?? [])->map(fn ($name) => ['name' => $name])->all()
        );

        return to_route('classrooms.show', $classroom)->with('success', "{$classroom->emoji} {$classroom->name} is ready!");
    }

    public function show(Classroom $classroom): Response
    {
        Gate::authorize('manage', $classroom);

        $today = Attendance::where('classroom_id', $classroom->id)->whereDate('date', today())->get();

        return Inertia::render('Classrooms/Show', [
            'classroom' => $classroom->only('id', 'name', 'emoji', 'colour'),
            'pupils' => $classroom->pupils()->get(['id', 'name']),
            'registerToday' => $today->isEmpty() ? null : [
                'here' => $today->where('present', true)->count(),
                'away' => $today->where('present', false)->count(),
            ],
            'starCount' => Star::whereIn('pupil_id', $classroom->pupils()->select('id'))->count(),
            'results' => $classroom->gameResults()->latest()->take(5)->get(['id', 'game', 'score', 'total', 'created_at']),
        ]);
    }

    public function edit(Classroom $classroom): Response
    {
        Gate::authorize('manage', $classroom);

        return Inertia::render('Classrooms/Edit', [
            ...$this->options(),
            'classroom' => $classroom->only('id', 'name', 'emoji', 'colour'),
            'pupils' => $classroom->pupils()->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $classroom->update($this->validated($request, withPupils: false));

        return to_route('classrooms.show', $classroom)->with('success', 'Class saved!');
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $classroom->delete();

        return to_route('dashboard')->with('success', 'Class deleted.');
    }

    private function options(): array
    {
        return ['emojis' => Classroom::EMOJIS, 'colours' => Classroom::COLOURS];
    }

    private function validated(Request $request, bool $withPupils = true): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'emoji' => ['required', Rule::in(Classroom::EMOJIS)],
            'colour' => ['required', Rule::in(Classroom::COLOURS)],
            ...($withPupils ? [
                'pupils' => ['array', 'max:40'],
                'pupils.*' => ['required', 'string', 'max:30'],
            ] : []),
        ]);
    }
}
