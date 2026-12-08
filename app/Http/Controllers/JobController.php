<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\ClassroomJob;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JobController extends Controller
{
    public function index(Classroom $classroom): Response
    {
        Gate::authorize('manage', $classroom);

        if (! $classroom->jobs()->exists()) {
            $classroom->jobs()->createMany(
                collect(ClassroomJob::STARTERS)->map(fn ($job) => ['emoji' => $job[0], 'name' => $job[1]])->all()
            );
        }

        return Inertia::render('Classrooms/Jobs', [
            'classroom' => $classroom->only('id', 'name', 'emoji', 'colour'),
            'pupils' => $classroom->pupils()->get(['id', 'name']),
            'jobs' => $classroom->jobs()->get()->map(fn (ClassroomJob $job) => [
                'id' => $job->id,
                'name' => $job->name,
                'emoji' => $job->emoji,
                'pupil_id' => $job->pupil_id,
                'done' => $job->isDoneToday(),
            ]),
            'emojis' => ClassroomJob::EMOJIS,
        ]);
    }

    public function store(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $classroom->jobs()->create($request->validate([
            'name' => ['required', 'string', 'max:40'],
            'emoji' => ['required', Rule::in(ClassroomJob::EMOJIS)],
        ]));

        return back();
    }

    public function update(Request $request, Classroom $classroom, ClassroomJob $job): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $data = $request->validate([
            'pupil_id' => ['sometimes', 'nullable', 'integer', Rule::in($classroom->pupils()->pluck('id'))],
            'done' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('pupil_id', $data)) {
            $job->pupil_id = $data['pupil_id'];
        }

        if (array_key_exists('done', $data)) {
            $job->done_on = $data['done'] ? today() : null;
        }

        $job->save();

        return back();
    }

    public function destroy(Classroom $classroom, ClassroomJob $job): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $job->delete();

        return back();
    }

    public function shuffle(Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $pupilIds = $classroom->pupils()->pluck('id')->shuffle()->values();

        if ($pupilIds->isNotEmpty()) {
            $classroom->jobs()->get()->each(function (ClassroomJob $job, int $i) use ($pupilIds) {
                $job->update([
                    'pupil_id' => $pupilIds[$i % $pupilIds->count()],
                    'done_on' => null,
                ]);
            });
        }

        return back()->with('success', 'New jobs for everyone! 🔀');
    }
}
