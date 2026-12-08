<?php

use App\Models\Classroom;
use App\Models\Pupil;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->classroom = Classroom::factory()->create();
    $this->actingAs($this->classroom->user);
});

it('shows the science games to the owner only', function (string $name, string $component) {
    $this->get(route($name, $this->classroom))
        ->assertInertia(fn (Assert $page) => $page->component($component)->where('classroom.id', $this->classroom->id));

    $this->actingAs(User::factory()->create())->get(route($name, $this->classroom))->assertForbidden();
})->with([
    ['classrooms.science.float-sink', 'Classrooms/Science/FloatSink'],
    ['classrooms.science.colours', 'Classrooms/Science/Colours'],
    ['classrooms.science.plant', 'Classrooms/Science/Plant'],
    ['classrooms.science.animals', 'Classrooms/Science/Animals'],
]);

it('gives float or sink the pupils for their guesses', function () {
    Pupil::factory()->for($this->classroom)->create(['name' => 'Amelia']);
    Pupil::factory()->for($this->classroom)->create(['name' => 'Oliver']);
    Pupil::factory()->create(['name' => 'Not in this class']);

    $this->get(route('classrooms.science.float-sink', $this->classroom))
        ->assertInertia(fn (Assert $page) => $page
            ->has('pupils', 2)
            ->where('pupils.0.name', 'Amelia'));
});

it('lets the top scientist get a science gold star', function () {
    $pupil = Pupil::factory()->for($this->classroom)->create();

    $this->post(route('pupils.stars.store', $pupil), ['reason' => 'Super science'])->assertSessionHasNoErrors();

    expect($pupil->stars()->first()->reason)->toBe('Super science');
});
