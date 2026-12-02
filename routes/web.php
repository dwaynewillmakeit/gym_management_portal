<?php

use App\Http\Livewire\Auth\ChangePassword;
use App\Http\Livewire\Client\All;
use App\Http\Livewire\Client\Create;
use App\Http\Livewire\Client\Show;
use Illuminate\Support\Facades\Route;

/*
| Every page is staff-only. The `can:` middleware gives a 403 before the page
| loads; the Livewire components check the same permissions again (through
| Policies) on every action.
*/

Route::middleware('auth')->group(function () {
  Route::get('/', function () {
    return view('welcome');
  })->name('dashboard');

  Route::prefix('clients')->group(function () {
    Route::get('/create', Create::class)->middleware('can:add clients')->name("clients.create");
    Route::get('/{client}', Show::class)->middleware('can:view clients')->name('clients.show');
    Route::get('/{client}/edit', Create::class)->middleware('can:edit clients')->name("clients.edit");
    Route::get('/', All::class)->middleware('can:view clients')->name('clients.all');
  });

  Route::get('users', \App\Http\Livewire\User\All::class)->middleware('can:view user accounts')->name('users.all');
  Route::get('roles', \App\Http\Livewire\Role\All::class)->middleware('can:manage roles')->name('roles.all');

  Route::get('change-password', ChangePassword::class)->name('change-password');
});


require __DIR__ . '/auth.php';
