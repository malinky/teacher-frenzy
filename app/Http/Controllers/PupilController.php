<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Pupil;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PupilController extends Controller
{
    public function store(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $classroom->pupils()->create($request->validate([
            'name' => ['required', 'string', 'max:30'],
        ]));

        return back();
    }

    public function update(Request $request, Classroom $classroom, Pupil $pupil): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $pupil->update($request->validate([
            'name' => ['required', 'string', 'max:30'],
        ]));

        return back();
    }

    public function destroy(Classroom $classroom, Pupil $pupil): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $pupil->delete();

        return back();
    }
}
