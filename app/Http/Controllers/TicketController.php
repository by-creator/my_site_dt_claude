<?php

namespace App\Http\Controllers;

use App\Events\TicketCreated;
use Illuminate\Support\Facades\Log;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;

class TicketController extends Controller
{
    public function __construct()
    {
        // Sécurise la suppression
        $this->middleware('auth')->only('truncate');
    }

    public function create()
    {
        // Génération d’un token unique à usage unique
        $formToken = Str::uuid()->toString();

        session()->put('ticket_form_token', $formToken);

        Log::info('Affichage page prise ticket', [
            'ip' => request()->ip(),
            'token' => $formToken
        ]);

        return view('ticket.create', [
            'services' => Service::all(),
            'formToken' => $formToken
        ]);
    }

    private function isOpen()
    {
        $now = now();

        return $now->between(
            now()->setTime(8, 0),
            now()->setTime(17, 0)
        );
    }

    public function store(Request $request)
    {
        Log::info('Tentative de prise de ticket', [
            'ip' => $request->ip(),
            'service_id' => $request->service_id,
            'time' => now()
        ]);

        // 🔒 Vérification horaire (activer si besoin)
        /*
        if (!$this->isOpen()) {
            Log::warning('Tentative hors horaire', [
                'ip' => $request->ip(),
            ]);

            return redirect()
                ->route('ticket.create')
                ->with('error', 'Service fermé.');
        }
        */

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
        ]);

        Log::info('Validation réussie', [
            'ip' => $request->ip(),
            'service_id' => $validated['service_id']
        ]);

        if (session()->has('ticket_taken_' . $validated['service_id'])) {

            Log::warning('Tentative double via session', [
                'ip' => $request->ip(),
                'service_id' => $validated['service_id']
            ]);

            return redirect()
                ->route('ticket.create')
                ->with('error', 'Ticket déjà pris.');
        }

        $alreadyTaken = Ticket::where('service_id', $validated['service_id'])
            ->where('ip_address', $request->ip())
            ->whereDate('created_at', today())
            ->exists();

        if ($alreadyTaken) {

            Log::warning('Tentative double via IP', [
                'ip' => $request->ip(),
                'service_id' => $validated['service_id']
            ]);

            return redirect()
                ->route('ticket.create')
                ->with('error', 'Un ticket a déjà été pris aujourd’hui.');
        }

        try {

            Log::info('Début transaction création ticket', [
                'ip' => $request->ip(),
                'service_id' => $validated['service_id']
            ]);

            $ticket = DB::transaction(function () use ($validated, $request) {

                $lastNumero = Ticket::where('service_id', $validated['service_id'])
                    ->lockForUpdate()
                    ->max('numero');

                Log::info('Dernier numéro récupéré', [
                    'service_id' => $validated['service_id'],
                    'last_numero' => $lastNumero
                ]);

                $newTicket = Ticket::create([
                    'service_id' => $validated['service_id'],
                    'numero'     => ((int) $lastNumero) + 1,
                    'statut'     => Ticket::EN_ATTENTE,
                    'ip_address' => $request->ip(),
                ]);

                Log::info('Ticket créé avec succès', [
                    'ticket_id' => $newTicket->id,
                    'numero' => $newTicket->numero
                ]);

                event(new TicketCreated($newTicket));

                Log::info('Event TicketCreated dispatché', [
                    'ticket_id' => $newTicket->id
                ]);

                return $newTicket;
            });

            session()->put('ticket_taken_' . $validated['service_id'], true);

            Log::info('Session verrouillée', [
                'ticket_id' => $ticket->id
            ]);

            return redirect()->route('ticket.show', $ticket);
        } catch (\Throwable $e) {

            Log::error('Erreur lors de la création du ticket', [
                'ip' => $request->ip(),
                'service_id' => $validated['service_id'] ?? null,
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('ticket.create')
                ->with('error', 'Une erreur est survenue.');
        }
    }

    public function show(Ticket $ticket)
    {
        return view('ticket.show', compact('ticket'));
    }

    public function truncate()
    {
        DB::table('tickets')->truncate();

        /*Log::warning('Table tickets vidée', [
            'user_id' => auth()->id()
        ]);*/

        return redirect()
            ->back()
            ->with('success', 'La table des tickets a été vidée avec succès.');
    }
}
