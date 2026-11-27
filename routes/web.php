<?php

use Illuminate\Support\Facades\Route;

// Один Blade-шаблон: нужный экран выбирает Vue по адресу.
Route::view('/', 'app');
Route::view('/q/{code}', 'app')->where('code', '[A-Za-z0-9]{12}');
