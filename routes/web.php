<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\AgentPanelController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;
use App\Http\Controllers\ScreenController;
use App\Http\Middleware\PreventBackTicket;
use App\Models\ScanToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

/*
Route::get('/', function () {
    return view('public.screen', [
        'pusherKey' => config('broadcasting.connections.pusher.key'),
        'pusherCluster' => config('broadcasting.connections.pusher.options.cluster'),
    ]);
})->name('public.screen');*/

Route::get('/', [ScreenController::class, 'index'])
    ->name('public.screen');



Route::get('/agent/{agent}', [AgentPanelController::class, 'index'])
    ->name('agent.dashboard');

Route::post('/agent/{agent}/call', [AgentPanelController::class, 'call'])
    ->name('agent.call');

Route::post('/agent/{agent}/rappel', [AgentPanelController::class, 'rappel'])
    ->name('agent.rappel');

Route::post('/agent/{agent}/close/{ticket}/{status}', [AgentPanelController::class, 'close'])
    ->name('agent.close');

Route::get('/scan', function (Request $request) {
    $token = Str::uuid();

    ScanToken::create([
        'token' => $token,
        'ip_address' => $request->ip(),
        'used' => false,
        'expires_at' => now()->addMinutes(2),
    ]);

    session(['scan_token' => $token]);

    Log::info('Token généré', [
        'token' => $token,
        'ip' => $request->ip(),
        'expires_at' => now()->addMinutes(2)->toDateTimeString()
    ]);

    return redirect()->route('ticket.create', ['token' => $token]);
})->name('ticket.scan');


Route::get('/ticket/create', [TicketController::class, 'create'])
    ->name('ticket.create');

Route::get('/ticket/{ticket}', [TicketController::class, 'show'])->middleware(PreventBackTicket::class)
    ->name('ticket.show');


Route::post('/ticket', [TicketController::class, 'store'])
    ->name('ticket.store');

Route::post('/tickets/truncate', [TicketController::class, 'truncate'])
    ->name('tickets.truncate');


Route::resource('/admin/services', ServiceController::class);
Route::resource('/admin/agents', AgentController::class);

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');

Route::get('/dashboard/ticket-detail', [DashboardController::class, 'ticketsDetail'])
    ->name('dashboard.tickets-detail');


Route::get(
    '/dashboard/ticket-detail/export',
    [DashboardController::class, 'exportTicketsDetail']
)->name('dashboard.tickets-detail.export');


/*
Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');*/

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('user-password.edit');
    Volt::route('settings/appearance', 'settings.appearance')->name('appearance.edit');

    Volt::route('settings/two-factor', 'settings.two-factor')
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('two-factor.show');
});
