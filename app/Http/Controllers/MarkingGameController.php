<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Support\SumBank;
use App\Support\WordBank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MarkingGameController extends Controller
{
    public function spelling(Classroom $classroom): Response
    {
        return $this->game($classroom, 'spelling', fn () => WordBank::sheet(3), shuffle: true);
    }

    public function maths(Classroom $classroom): Response
    {
        return $this->game($classroom, 'maths', fn () => SumBank::sheet());
    }

    public function storeResult(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('manage', $classroom);

        $data = $request->validate([
            'game' => ['required', 'in:spelling,maths'],
            'total' => ['required', 'integer', 'min:1', 'max:1000'],
            'score' => ['required', 'integer', 'min:0', 'lte:total'],
        ]);

        $classroom->gameResults()->create($data);

        return back();
    }

    private function game(Classroom $classroom, string $game, callable $sheet, bool $shuffle = false): Response
    {
        Gate::authorize('manage', $classroom);

        return Inertia::render('Classrooms/Marking', [
            'classroom' => $classroom->only('id', 'name', 'emoji', 'colour'),
            'game' => $game,
            'sheets' => $classroom->pupils()->get(['id', 'name'])
                ->when($shuffle, fn ($pupils) => $pupils->shuffle())
                ->map(fn ($pupil) => [
                    'pupil' => $pupil,
                    'items' => $sheet(),
                ])
                ->values(),
        ]);
    }
}
