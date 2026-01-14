<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        return view('dashboard', [
            'total' => Ticket::count(),
            'waiting' => Ticket::where('statut','en_attente')->count(),
            'inProgress' => Ticket::where('statut','en_cours')->count(),
            'avgTime' => Ticket::whereNotNull('termine_at')
                ->avg(DB::raw('TIMESTAMPDIFF(SECOND, appel_at, termine_at)')),

            'agents' => Agent::withCount('tickets')
                ->get()
                ->map(fn($a) => (object)[
                    'name' => $a->name,
                    'tickets_count' => $a->tickets_count,
                    'avg_time' => Ticket::where('agent_id',$a->id)
                        ->whereNotNull('termine_at')
                        ->avg(DB::raw('TIMESTAMPDIFF(SECOND, appel_at, termine_at)'))
                ])
        ]);
    }
}

