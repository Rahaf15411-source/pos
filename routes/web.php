<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\Pos;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/pos', Pos::class)->middleware('auth')->name('pos');