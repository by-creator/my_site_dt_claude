<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use App\Models\Ticket;

class PreventBackTicket
{
    public function handle(Request $request, Closure $next)
    {
        $ticket = $request->route('ticket');

        // On vérifie que l'utilisateur a bien "pris" ce ticket dans cette session
        $takenTickets = session()->get('tickets_taken', []);

        if (!in_array($ticket->id, $takenTickets)) {
            return redirect()->route('ticket.create')
                ->with('error', 'Vous ne pouvez pas accéder à ce ticket.');
        }

        $response = $next($request);

        // Bloquer le cache navigateur pour que retour arrière recharge la page
        return $response->header('Cache-Control', 'no-cache, no-store, must-revalidate')
                        ->header('Pragma', 'no-cache')
                        ->header('Expires', '0');
    }
}