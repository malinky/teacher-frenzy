<?php

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Pupil;
use App\Models\Star;
use App\Support\SumBank;
use App\Support\WordBank;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->classroom = Classroom::factory()->create();
    $this->pupils = Pupil::factory()->count(3)->for($this->classroom)->create();
    $this->actingAs($this->classroom->user);
});

it('takes the register once per day, updating if taken again', function () {
    [$a, $b, $c] = $this->pupils;

    $this->post(route('classrooms.register.store', $this->classroom), ['present' => [$a->id, $b->id]])->assertRedirect();
    $this->post(route('classrooms.register.store', $this->classroom), ['present' => [$a->id, $c->id]])->assertRedirect();

    expect(Attendance::count())->toBe(3)
        ->and(Attendance::where('pupil_id', $b->id)->value('present'))->toBeFalse()
        ->and(Attendance::where('pupil_id', $c->id)->value('present'))->toBeTrue();

    $this->get(route('classrooms.register', $this->classroom))
        ->assertInertia(fn (Assert $page) => $page->component('Classrooms/Register')->has('today', 3));
});

it('does not accept pupils from another class on the register', function () {
    $stranger = Pupil::factory()->create();

    $this->post(route('classrooms.register.store', $this->classroom), ['present' => [$stranger->id]])
        ->assertSessionHasErrors('present.0');
});

it('gives each pupil a spelling sheet of three pictured words', function () {
    $this->get(route('classrooms.spelling', $this->classroom))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Classrooms/Marking')
            ->where('game', 'spelling')
            ->has('sheets', 3)
            ->has('sheets.0.items', 3)
            ->has('sheets.0.items.0', fn (Assert $item) => $item
                ->hasAll(['picture', 'written', 'correct', 'is_correct'])));
});

it('gives each pupil a maths sheet', function () {
    $this->get(route('classrooms.maths', $this->classroom))
        ->assertInertia(fn (Assert $page) => $page->where('game', 'maths')->has('sheets.0.items', 3));
});

it('saves a marking result', function () {
    $this->post(route('classrooms.results.store', $this->classroom), ['game' => 'spelling', 'score' => 8, 'total' => 9])->assertRedirect();
    $this->post(route('classrooms.results.store', $this->classroom), ['game' => 'spelling', 'score' => 10, 'total' => 9])->assertSessionHasErrors('score');

    expect($this->classroom->gameResults()->count())->toBe(1);
});

it('gives and removes gold stars and picks a star of the week', function () {
    [$a, $b] = $this->pupils;

    $this->post(route('pupils.stars.store', $a), ['reason' => 'Kind']);
    $this->post(route('pupils.stars.store', $a));
    $this->post(route('pupils.stars.store', $b));

    $this->get(route('classrooms.stars', $this->classroom))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Classrooms/Stars')
            ->where('starOfTheWeek', [$a->id]));

    $this->delete(route('stars.destroy', Star::first()));
    expect(Star::count())->toBe(2);
});

it('does not let another teacher give stars', function () {
    $other = Classroom::factory()->create();

    $this->post(route('pupils.stars.store', Pupil::factory()->for($other)->create()))->assertForbidden();
});

it('saves the seating plan', function () {
    [$a, $b, $c] = $this->pupils;

    $this->put(route('classrooms.seating.update', $this->classroom), ['seats' => [
        ['id' => $a->id, 'seat' => 0],
        ['id' => $b->id, 'seat' => 5],
    ]])->assertRedirect();

    expect($a->fresh()->seat)->toBe(0)
        ->and($b->fresh()->seat)->toBe(5)
        ->and($c->fresh()->seat)->toBeNull();

    $this->put(route('classrooms.seating.update', $this->classroom), ['seats' => [
        ['id' => $a->id, 'seat' => 1],
        ['id' => $b->id, 'seat' => 1],
    ]])->assertSessionHasErrors();
});

it('keeps the maths small: every answer is 5 or less', function () {
    foreach (range(1, 50) as $i) {
        foreach (SumBank::sheet() as $sum) {
            preg_match('/= (\d+)$/', $sum['correct'], $m);
            expect((int) $m[1])->toBeLessThanOrEqual(5);
        }
    }
});

it('never misspells a word into itself', function () {
    foreach (array_keys(WordBank::WORDS) as $word) {
        foreach (range(1, 20) as $i) {
            $wrong = WordBank::misspell($word);
            expect($wrong)->not->toBe($word)
                ->and(abs(strlen($wrong) - strlen($word)))->toBeLessThanOrEqual(1);
        }
    }
});
