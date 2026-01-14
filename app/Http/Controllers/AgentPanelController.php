<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Ticket;
use App\Events\TicketCalled;
use App\Events\TicketClosed;
use Illuminate\Support\Facades\DB;

class AgentPanelController extends Controller
{
    public function index(Agent $agent)
    {
        return view('agent.dashboard', [
            'agent' => $agent,

            'currentTicket' => Ticket::where('agent_id', $agent->id)
                ->where('statut', Ticket::EN_COURS)
                ->first(),

            'waitingTickets' => Ticket::where('service_id', $agent->service_id)
                ->where('statut', Ticket::EN_ATTENTE)
                ->orderBy('created_at')
                ->get(),
        ]);
    }

    public function call(Agent $agent)
    {
        // 🔒 Interdire si agent a déjà un ticket en cours
        if ($agent->tickets()->where('statut', 'en_cours')->exists()) {
            abort(409, 'Agent déjà occupé');
        }

        $ticket = Ticket::where('service_id', $agent->service_id)
            ->where('statut', 'en_attente')
            ->orderBy('created_at')
            ->firstOrFail();

        $ticket->update([
            'statut'    => 'en_cours',
            'agent_id'  => $agent->id,
            'appel_at'  => now(),
        ]);

        event(new TicketCalled($ticket));

        return response()->json([
            'status' => 'Client appelé',
            'ticket_id' => $ticket->id,
        ]);
    }


    public function rappel(Agent $agent)
    {
        $ticket = Ticket::where('agent_id', $agent->id)
            ->where('statut', Ticket::EN_COURS)
            ->first();

        if (!$ticket) {
            return response()->json(['status' => 'Impossible de rappeler ce client.']);
        }

        $ticket->update(['appel_at' => now()]);

        event(new TicketCalled($ticket));
        //broadcast(new TicketCalled($ticket));

        return response()->json(['status' => 'Client rappelé.']);
    }

    public function close(Agent $agent, Ticket $ticket, string $status)
    {
        abort_if($ticket->agent_id !== $agent->id, 403);

        $ticket->update([
            'statut'     => $status,
            'termine_at' => now(),
        ]);

        event(new TicketClosed($ticket));

        return response()->json([
            'status' => 'Ticket clôturé',
        ]);
    }
}
