<?php

use App\Models\Classroom;
use App\Models\ClassroomJob;
use App\Models\Pupil;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->classroom = Classroom::factory()->create();
    $this->pupils = Pupil::factory()->count(3)->for($this->classroom)->create();
    $this->actingAs($this->classroom->user);
});

it('shows the tidy up games to the owner only', function (string $name, string $component) {
    $this->get(route($name, $this->classroom))
        ->assertInertia(fn (Assert $page) => $page->component($component)->where('classroom.id', $this->classroom->id));

    $this->actingAs(User::factory()->create())->get(route($name, $this->classroom))->assertForbidden();
})->with([
    ['classrooms.tidy', 'Classrooms/TidySort'],
    ['classrooms.whiteboard', 'Classrooms/Whiteboard'],
    ['classrooms.litter', 'Classrooms/Litter'],
    ['classrooms.jobs', 'Classrooms/Jobs'],
]);

it('gives the litter game the best score so far', function () {
    $this->classroom->gameResults()->createMany([
        ['game' => 'litter', 'score' => 12, 'total' => 20],
        ['game' => 'litter', 'score' => 17, 'total' => 22],
        ['game' => 'spelling', 'score' => 30, 'total' => 30],
    ]);

    $this->get(route('classrooms.litter', $this->classroom))
        ->assertInertia(fn (Assert $page) => $page->where('best', 17));
});

it('saves tidy and litter results but not unknown games', function () {
    $this->post(route('classrooms.results.store', $this->classroom), ['game' => 'tidy', 'score' => 9, 'total' => 10])->assertSessionHasNoErrors();
    $this->post(route('classrooms.results.store', $this->classroom), ['game' => 'litter', 'score' => 15, 'total' => 18])->assertSessionHasNoErrors();
    $this->post(route('classrooms.results.store', $this->classroom), ['game' => 'hopscotch', 'score' => 1, 'total' => 1])->assertSessionHasErrors('game');

    expect($this->classroom->gameResults()->count())->toBe(2);
});

it('creates the starter jobs once', function () {
    $this->get(route('classrooms.jobs', $this->classroom))
        ->assertInertia(fn (Assert $page) => $page->has('jobs', count(ClassroomJob::STARTERS)));
    $this->get(route('classrooms.jobs', $this->classroom));

    expect($this->classroom->jobs()->count())->toBe(count(ClassroomJob::STARTERS));
});

it('adds and removes jobs', function () {
    $this->post(route('classrooms.jobs.store', $this->classroom), ['name' => 'Hamster feeder', 'emoji' => '🐹'])->assertSessionHasNoErrors();
    $job = $this->classroom->jobs()->first();
    expect($job->name)->toBe('Hamster feeder');

    $this->post(route('classrooms.jobs.store', $this->classroom), ['name' => 'Bad', 'emoji' => '💣'])->assertSessionHasErrors('emoji');

    $this->delete(route('classrooms.jobs.destroy', [$this->classroom, $job]));
    expect(ClassroomJob::count())->toBe(0);
});

it('assigns a pupil from this class only', function () {
    $job = $this->classroom->jobs()->create(['name' => 'Line leader', 'emoji' => '🚪']);
    $stranger = Pupil::factory()->create();

    $this->patch(route('classrooms.jobs.update', [$this->classroom, $job]), ['pupil_id' => $this->pupils[0]->id])->assertSessionHasNoErrors();
    expect($job->fresh()->pupil_id)->toBe($this->pupils[0]->id);

    $this->patch(route('classrooms.jobs.update', [$this->classroom, $job]), ['pupil_id' => $stranger->id])->assertSessionHasErrors('pupil_id');

    $this->patch(route('classrooms.jobs.update', [$this->classroom, $job]), ['pupil_id' => null]);
    expect($job->fresh()->pupil_id)->toBeNull();
});

it('ticks a job off for today only', function () {
    $job = $this->classroom->jobs()->create(['name' => 'Bin monitor', 'emoji' => '🗑️']);

    $this->patch(route('classrooms.jobs.update', [$this->classroom, $job]), ['done' => true]);
    expect($job->fresh()->isDoneToday())->toBeTrue();

    $this->patch(route('classrooms.jobs.update', [$this->classroom, $job]), ['done' => false]);
    expect($job->fresh()->done_on)->toBeNull();

    $job->update(['done_on' => today()->subDay()]);
    $this->get(route('classrooms.jobs', $this->classroom))
        ->assertInertia(fn (Assert $page) => $page->where('jobs.0.done', false));
});

it('shuffles jobs between different pupils and clears ticks', function () {
    foreach (['A', 'B', 'C'] as $name) {
        $this->classroom->jobs()->create(['name' => $name, 'emoji' => '🌱', 'done_on' => today()]);
    }

    $this->post(route('classrooms.jobs.shuffle', $this->classroom))->assertRedirect();

    $jobs = $this->classroom->jobs()->get();
    expect($jobs->pluck('pupil_id')->unique()->count())->toBe(3)
        ->and($jobs->pluck('pupil_id')->diff($this->pupils->pluck('id')))->toBeEmpty()
        ->and($jobs->whereNotNull('done_on'))->toBeEmpty();
});

it('frees the job when its pupil leaves the class', function () {
    $job = $this->classroom->jobs()->create(['name' => 'Book monitor', 'emoji' => '📚', 'pupil_id' => $this->pupils[0]->id]);

    $this->delete(route('classrooms.pupils.destroy', [$this->classroom, $this->pupils[0]]));

    expect($job->fresh()->pupil_id)->toBeNull();
});

it('will not change a job through a different class', function () {
    $otherJob = Classroom::factory()->create()->jobs()->create(['name' => 'X', 'emoji' => '🌱']);

    $this->patch(route('classrooms.jobs.update', [$this->classroom, $otherJob]), ['done' => true])->assertNotFound();
    $this->delete(route('classrooms.jobs.destroy', [$this->classroom, $otherJob]))->assertNotFound();
});

it('does not let another teacher change jobs', function () {
    $job = $this->classroom->jobs()->create(['name' => 'X', 'emoji' => '🌱']);

    $this->actingAs(User::factory()->create());
    $this->patch(route('classrooms.jobs.update', [$this->classroom, $job]), ['done' => true])->assertForbidden();
    $this->post(route('classrooms.jobs.shuffle', $this->classroom))->assertForbidden();
});
