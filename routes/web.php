<?php

use App\Livewire\Auth\ChangePassword;
use App\Livewire\Client\All;
use App\Livewire\Client\Create;
use App\Livewire\Client\Show;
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
    // Trainers with only "view assigned clients" may open their own clients (ClientPolicy, C32).
    Route::get('/{client}', Show::class)->middleware('can:view,client')->name('clients.show');
    // Progress: assessments and/or workouts, each section with its own permission (R47).
    Route::get('/{client}/progress', \App\Livewire\Progress\ClientProgress::class)->whereNumber('client')
      ->middleware('can:viewProgress,client')->name('clients.progress');
    Route::get('/{client}/progress/pdf', [\App\Http\Controllers\DocumentController::class, 'progress'])->whereNumber('client')
      ->middleware('can:viewProgress,client')->name('clients.progress.pdf');
    Route::get('/{client}/edit', Create::class)->middleware('can:edit clients')->name("clients.edit");
    Route::get('/', All::class)->middleware('can:viewAny,App\Models\Client')->name('clients.all');
  });

  Route::prefix('memberships')->group(function () {
    Route::get('/plans', \App\Livewire\Membership\Plans::class)->middleware('can:view membership plans')->name('memberships.plans');
    Route::get('/overview', \App\Livewire\Membership\Overview::class)->middleware('can:view memberships')->name('memberships.overview');
    Route::get('/purchase', \App\Livewire\Membership\Purchase::class)->middleware('can:purchase memberships')->name('memberships.purchase');
    Route::get('/{membership}', \App\Livewire\Membership\Show::class)->whereNumber('membership')->middleware('can:view memberships')->name('memberships.show');
    Route::get('/{membership}/receipt', [\App\Http\Controllers\DocumentController::class, 'receipt'])->whereNumber('membership')
      ->middleware('can:viewReceipt,membership')->name('memberships.receipt');
    Route::get('/', \App\Livewire\Membership\All::class)->middleware('can:view memberships')->name('memberships.all');
  });

  Route::get('clients/{client}/renew-membership', \App\Livewire\Membership\Renew::class)
    ->middleware('can:renew memberships')->name('memberships.renew');

  Route::prefix('finance')->group(function () {
    Route::get('/', \App\Livewire\Finance\Summary::class)->middleware('can:view finance summary')->name('finance.summary');
    Route::get('/income', \App\Livewire\Finance\Income::class)->middleware('can:view income')->name('finance.income');
    Route::get('/expenses', \App\Livewire\Finance\Expenses::class)->middleware('can:view expenses')->name('finance.expenses');
    Route::get('/categories', \App\Livewire\Finance\Categories::class)->middleware('can:manage finance categories')->name('finance.categories');
  });

  Route::prefix('reports')->group(function () {
    Route::get('/financial', \App\Livewire\Reports\Financial::class)->middleware('can:view-financial-report')->name('reports.financial');
    Route::get('/memberships', \App\Livewire\Reports\Memberships::class)->middleware('can:view-membership-report')->name('reports.memberships');
    Route::get('/training', \App\Livewire\Reports\Training::class)->middleware('can:view-training-report')->name('reports.training');
  });

  Route::prefix('trainers')->group(function () {
    Route::get('/{trainer}', \App\Livewire\Trainer\Show::class)->whereNumber('trainer')->middleware('can:view trainers')->name('trainers.show');
    Route::get('/', \App\Livewire\Trainer\All::class)->middleware('can:view trainers')->name('trainers.all');
  });

  // Trainers with only "view assigned clients" may open the groups they lead (TrainingGroupPolicy, C35).
  Route::prefix('training-groups')->group(function () {
    Route::get('/{group}', \App\Livewire\TrainingGroup\Show::class)->whereNumber('group')->middleware('can:view,group')->name('training-groups.show');
    Route::get('/{group}/progress', \App\Livewire\Progress\GroupProgress::class)->whereNumber('group')
      ->middleware('can:viewProgress,group')->name('training-groups.progress');
    Route::get('/', \App\Livewire\TrainingGroup\All::class)->middleware('can:viewAny,App\Models\TrainingGroup')->name('training-groups.all');
  });

  Route::prefix('exercises')->group(function () {
    Route::get('/lists', \App\Livewire\Exercise\Lists::class)->middleware('can:manage exercises')->name('exercises.lists');
    Route::get('/{exercise}', \App\Livewire\Exercise\Show::class)->whereNumber('exercise')->middleware('can:view exercises')->name('exercises.show');
    Route::get('/', \App\Livewire\Exercise\All::class)->middleware('can:view exercises')->name('exercises.all');
  });

  // Routines are private to their owner unless the user has "manage all routines" (RoutinePolicy, C42).
  Route::prefix('routines')->group(function () {
    Route::get('/{routine}', \App\Livewire\Routine\Show::class)->whereNumber('routine')->middleware('can:view,routine')->name('routines.show');
    Route::get('/', \App\Livewire\Routine\All::class)->middleware('can:viewAny,App\Models\Routine')->name('routines.all');
  });

  // Plans are reached from the client profile or group page; visibility follows the client / group (TrainingPlanPolicy, R36).
  Route::get('/training-plans/{plan}', \App\Livewire\TrainingPlan\Show::class)->whereNumber('plan')->middleware('can:view,plan')->name('training-plans.show');

  // Workout logs follow the client's visibility (WorkoutLogPolicy, R42); new logs may start from ?workout= or ?session= (C54).
  Route::get('/clients/{client}/workout-logs/new', \App\Livewire\WorkoutLog\Editor::class)->whereNumber('client')
    ->middleware('can:createForClient,App\Models\WorkoutLog,client')->name('workout-logs.create');
  // Group logging: one log per member present, from ?session= or ?workout= of the group's plans (C58–C60, R45).
  Route::get('/training-groups/{group}/workout-logs/new', \App\Livewire\WorkoutLog\GroupEditor::class)->whereNumber('group')
    ->middleware('can:createForGroup,App\Models\WorkoutLog,group')->name('workout-logs.group-create');
  Route::get('/workout-logs/{log}', \App\Livewire\WorkoutLog\Show::class)->whereNumber('log')->middleware('can:view,log')->name('workout-logs.show');
  Route::get('/workout-logs/{log}/edit', \App\Livewire\WorkoutLog\Editor::class)->whereNumber('log')->middleware('can:update,log')->name('workout-logs.edit');

  // The week schedule lists only sessions of clients / groups the user can see (TrainingSession::scopeVisibleTo, R39).
  Route::get('/schedule', \App\Livewire\Schedule\Week::class)->middleware('can:viewAny,App\Models\TrainingSession')->name('schedule.week');

  Route::get('users',\App\Livewire\User\All::class)->middleware('can:view user accounts')->name('users.all');
  Route::get('roles', \App\Livewire\Role\All::class)->middleware('can:manage roles')->name('roles.all');

  // Administration (MVP 16): audit history (C83) and gym settings (R57).
  Route::get('/audit-log', \App\Livewire\Admin\AuditLog::class)->middleware('can:viewAny,App\Models\AuditLog')->name('audit.index');
  Route::get('/settings', \App\Livewire\Admin\Settings::class)->middleware('can:update,App\Models\Setting')->name('settings.edit');

  Route::get('change-password', ChangePassword::class)->name('change-password');
});


require __DIR__ . '/auth.php';
