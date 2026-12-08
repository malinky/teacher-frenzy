<?php

use App\Models\Classroom;
use App\Models\Pupil;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('creates a class with pupils', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('classrooms.store'), [
        'name' => 'Pandas',
        'emoji' => '🐼',
        'colour' => 'pink',
        'pupils' => ['Amelia', 'Oliver'],
    ])->assertRedirect();

    $classroom = $user->classrooms()->first();
    expect($classroom->name)->toBe('Pandas')
        ->and($classroom->emoji)->toBe('🐼')
        ->and($classroom->pupils()->pluck('name')->all())->toBe(['Amelia', 'Oliver']);
});

it('rejects an emoji that is not on the list', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('classrooms.store'), ['name' => 'X', 'emoji' => '💩', 'colour' => 'pink'])
        ->assertSessionHasErrors('emoji');
});

it('lists only my classes on the dashboard', function () {
    $user = User::factory()->create();
    Classroom::factory()->for($user)->create(['name' => 'Mine']);
    Classroom::factory()->create(['name' => 'Not mine']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('classrooms', 1)
            ->where('classrooms.0.name', 'Mine'));
});

it('does not let another user see or change a class', function () {
    $classroom = Classroom::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('classrooms.show', $classroom))->assertForbidden();
    $this->actingAs($other)->get(route('classrooms.register', $classroom))->assertForbidden();
    $this->actingAs($other)->get(route('classrooms.spelling', $classroom))->assertForbidden();
    $this->actingAs($other)->get(route('classrooms.stars', $classroom))->assertForbidden();
    $this->actingAs($other)->delete(route('classrooms.destroy', $classroom))->assertForbidden();
    $this->actingAs($other)->post(route('classrooms.pupils.store', $classroom), ['name' => 'Sneaky'])->assertForbidden();
});

it('updates and deletes a class', function () {
    $classroom = Classroom::factory()->create();

    $this->actingAs($classroom->user)->put(route('classrooms.update', $classroom), [
        'name' => 'Lions', 'emoji' => '🦁', 'colour' => 'amber',
    ])->assertRedirect(route('classrooms.show', $classroom));
    expect($classroom->fresh()->name)->toBe('Lions');

    $this->actingAs($classroom->user)->delete(route('classrooms.destroy', $classroom))->assertRedirect(route('dashboard'));
    expect(Classroom::count())->toBe(0);
});

it('adds, renames and removes pupils', function () {
    $classroom = Classroom::factory()->create();
    $this->actingAs($classroom->user);

    $this->post(route('classrooms.pupils.store', $classroom), ['name' => 'Isla']);
    $pupil = $classroom->pupils()->first();
    expect($pupil->name)->toBe('Isla');

    $this->patch(route('classrooms.pupils.update', [$classroom, $pupil]), ['name' => 'Isla B']);
    expect($pupil->fresh()->name)->toBe('Isla B');

    $this->delete(route('classrooms.pupils.destroy', [$classroom, $pupil]));
    expect(Pupil::count())->toBe(0);
});

it('will not remove a pupil through a different class', function () {
    $classroom = Classroom::factory()->create();
    $otherPupil = Pupil::factory()->create();

    $this->actingAs($classroom->user)
        ->delete(route('classrooms.pupils.destroy', [$classroom, $otherPupil]))
        ->assertNotFound();
});
