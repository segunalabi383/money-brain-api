<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    // Check if user has token in localStorage (handled by frontend)
    return view('welcome');
});

// Authentication routes
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

// Dashboard
Route::get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard');

// Profile
Route::get('/profile', function () {
    return view('profile');
})->name('profile');

// Projects
Route::get('/projects', function () {
    return view('projects.index');
})->name('projects.index');

Route::get('/projects/create', function () {
    return view('projects.create');
})->name('projects.create');

Route::get('/projects/{id}', function ($id) {
    return view('projects.show', ['id' => $id]);
})->name('projects.show');

Route::get('/projects/{id}/edit', function ($id) {
    return view('projects.edit', ['id' => $id]);
})->name('projects.edit');

// Teams (Executive only - access controlled by frontend)
Route::get('/teams', function () {
    return view('teams.index');
})->name('teams.index');

Route::get('/teams/create', function () {
    return view('teams.create');
})->name('teams.create');

Route::get('/teams/{id}', function ($id) {
    return view('teams.show', ['id' => $id]);
})->name('teams.show');

Route::get('/teams/{id}/edit', function ($id) {
    return view('teams.edit', ['id' => $id]);
})->name('teams.edit');

// Reviews
Route::get('/reviews', function () {
    return view('reviews.index');
})->name('reviews.index');

Route::get('/reviews/create', function () {
    return view('reviews.create');
})->name('reviews.create');

Route::get('/reviews/{id}', function ($id) {
    return view('reviews.show', ['id' => $id]);
})->name('reviews.show');

Route::get('/reviews/{id}/edit', function ($id) {
    return view('reviews.edit', ['id' => $id]);
})->name('reviews.edit');
