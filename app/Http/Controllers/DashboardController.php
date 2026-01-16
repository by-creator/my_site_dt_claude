<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Exports\TicketsDetailExport;
use Maatwebsite\Excel\Facades\Excel;

class DashboardController extends Controller
{
    public function index()
    {
        return view('dashboard', [
            
            /* ===============================
       📊 STATS PAR SERVICE
       =============================== */
            'statsByService' => \App\Models\Service::withCount([
                'tickets as en_attente' => fn($q) => $q->where('statut', 'en_attente'),
                'tickets as en_cours'   => fn($q) => $q->where('statut', 'en_cours'),
                'tickets as termine'    => fn($q) => $q->where('statut', 'termine'),
                'tickets as incomplet'  => fn($q) => $q->where('statut', 'incomplet'),
                'tickets as absent'     => fn($q) => $q->where('statut', 'absent'),
            ])->get(),
        ]);
    }

    public function ticketsDetail(Request $request)
    {
        $agents = Agent::all();


        // ✅ UNE SEULE requête (on supprime le doublon)
        $tickets = Ticket::with('agent')
            ->whereNotNull('appel_at')
            ->whereNotNull('termine_at')

            // 🔍 Filtres
            ->when(
                $request->filled('agent_id'),
                fn($q) =>
                $q->where('agent_id', $request->agent_id)
            )
            ->when(
                $request->filled('statut'),
                fn($q) =>
                $q->where('statut', $request->statut)
            )
            ->when(
                $request->filled('date'),
                fn($q) =>
                $q->whereDate('appel_at', $request->date)
            )

            ->when(
                $request->filled('statut'),
                fn($q) =>
                $q->where('statut', $request->statut)
            )

            ->orderByDesc('appel_at')
            ->paginate(5)
            ->appends($request->query()); // ⭐ pagination conservant les filtres

        /* ===============================
       ⏱️ CALCULS TEMPS (ticket par ticket)
       =============================== */
        $tickets->getCollection()->transform(function ($ticket) {

            // ⌛ Temps d’attente (prise → appel)
            if ($ticket->created_at && $ticket->appel_at) {
                $ticket->temps_attente = Carbon::parse($ticket->created_at)
                    ->diff($ticket->appel_at)
                    ->format('%H:%I:%S');
            } else {
                $ticket->temps_attente = null;
            }

            // ⏱️ Temps de traitement (appel → fin)
            if ($ticket->appel_at && $ticket->termine_at) {
                $ticket->duree_traitement = Carbon::parse($ticket->appel_at)
                    ->diff($ticket->termine_at)
                    ->format('%H:%I:%S');
            } else {
                $ticket->duree_traitement = null;
            }

            return $ticket;
        });



        return view('dashboard.tickets-detail', compact('tickets', 'agents'));
    }

    public function exportTicketsDetail(Request $request)
    {
        $date = Carbon::now()->format('d-m-Y');

        return Excel::download(
            new TicketsDetailExport($request),
            "{$date}_tickets_detail.xlsx"
        );
    }
}
