<?php

use Illuminate\Support\Facades\Route;

Route::view('/chat', 'chat')->name('chat');

// Livewire AI workspace (session auth via the Breeze login controllers).
Route::view('/workspace', 'workspace')->middleware('auth')->name('workspace');
Route::redirect('/dashboard', '/workspace')->name('dashboard');

Route::redirect('/', '/workspace');

Route::get('/login', fn () => view('auth.login'))
    ->middleware('guest')
    ->name('login.form');

Route::get('/register', fn () => view('auth.register'))
    ->middleware('guest')
    ->name('register.form');

Route::fallback(function () {
    return view('errors.404');
});

require __DIR__.'/auth.php';
