<?php

use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\MarkingGameController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PupilController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ScienceController;
use App\Http\Controllers\SeatingController;
use App\Http\Controllers\StarController;
use App\Http\Controllers\TidyController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? to_route('dashboard') : to_route('login'));

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [ClassroomController::class, 'index'])->name('dashboard');
    Route::resource('classrooms', ClassroomController::class)->except('index');

    Route::scopeBindings()->group(function () {
        Route::post('classrooms/{classroom}/pupils', [PupilController::class, 'store'])->name('classrooms.pupils.store');
        Route::patch('classrooms/{classroom}/pupils/{pupil}', [PupilController::class, 'update'])->name('classrooms.pupils.update');
        Route::delete('classrooms/{classroom}/pupils/{pupil}', [PupilController::class, 'destroy'])->name('classrooms.pupils.destroy');

        Route::patch('classrooms/{classroom}/jobs/{job}', [JobController::class, 'update'])->name('classrooms.jobs.update');
        Route::delete('classrooms/{classroom}/jobs/{job}', [JobController::class, 'destroy'])->name('classrooms.jobs.destroy');
    });

    Route::get('classrooms/{classroom}/register', [RegisterController::class, 'show'])->name('classrooms.register');
    Route::post('classrooms/{classroom}/register', [RegisterController::class, 'store'])->name('classrooms.register.store');

    Route::get('classrooms/{classroom}/spelling', [MarkingGameController::class, 'spelling'])->name('classrooms.spelling');
    Route::get('classrooms/{classroom}/maths', [MarkingGameController::class, 'maths'])->name('classrooms.maths');
    Route::post('classrooms/{classroom}/results', [MarkingGameController::class, 'storeResult'])->name('classrooms.results.store');

    Route::get('classrooms/{classroom}/stars', [StarController::class, 'index'])->name('classrooms.stars');
    Route::post('pupils/{pupil}/stars', [StarController::class, 'store'])->name('pupils.stars.store');
    Route::delete('stars/{star}', [StarController::class, 'destroy'])->name('stars.destroy');

    Route::get('classrooms/{classroom}/jobs', [JobController::class, 'index'])->name('classrooms.jobs');
    Route::post('classrooms/{classroom}/jobs', [JobController::class, 'store'])->name('classrooms.jobs.store');
    Route::post('classrooms/{classroom}/jobs/shuffle', [JobController::class, 'shuffle'])->name('classrooms.jobs.shuffle');

    Route::get('classrooms/{classroom}/tidy', [TidyController::class, 'sort'])->name('classrooms.tidy');
    Route::get('classrooms/{classroom}/whiteboard', [TidyController::class, 'whiteboard'])->name('classrooms.whiteboard');
    Route::get('classrooms/{classroom}/litter', [TidyController::class, 'litter'])->name('classrooms.litter');

    Route::get('classrooms/{classroom}/science/float-sink', [ScienceController::class, 'floatSink'])->name('classrooms.science.float-sink');
    Route::get('classrooms/{classroom}/science/colours', [ScienceController::class, 'colours'])->name('classrooms.science.colours');
    Route::get('classrooms/{classroom}/science/plant', [ScienceController::class, 'plant'])->name('classrooms.science.plant');
    Route::get('classrooms/{classroom}/science/animals', [ScienceController::class, 'animals'])->name('classrooms.science.animals');

    Route::get('classrooms/{classroom}/seating', [SeatingController::class, 'show'])->name('classrooms.seating');
    Route::put('classrooms/{classroom}/seating', [SeatingController::class, 'update'])->name('classrooms.seating.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
