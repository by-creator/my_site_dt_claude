<?php

namespace App\Http\Controllers;

use App\Events\TicketCalled;
use App\Events\TicketClosed;
use App\Models\Agent;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Events\TicketCreated;


class TicketController extends Controller
{

    public function create()
    {
        return view('ticket.create', [
            'services' => Service::all()
        ]);
    }
    public function store(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
        ]);

        $ticket = null;

        DB::transaction(function () use ($request, &$ticket) {

            $lastNumero = Ticket::where('service_id', $request->service_id)
                ->lockForUpdate()
                ->max('numero');

            $ticket = Ticket::create([
                'service_id' => $request->service_id,
                'numero'     => ((int) $lastNumero) + 1,
                'statut'     => Ticket::EN_ATTENTE,
            ]);
             event(new TicketCreated($ticket));
        });

        return redirect()
            ->route('ticket.show', $ticket);
    }

    public function show(Ticket $ticket)
    {
        return view('ticket.show', compact('ticket'));
    }

    public function truncate()
    {
        DB::table('tickets')->truncate();

        return redirect()
            ->back()
            ->with('success', 'La table des tickets a été vidée avec succès.');
    }
    
}
