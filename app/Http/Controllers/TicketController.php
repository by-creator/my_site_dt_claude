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

    public function create()
    {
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
        return $now->between(now()->setTime(8, 0), now()->setTime(17, 0));
    }

    public function store(Request $request)
    {
        Log::info('Tentative de prise de ticket (scan)', [
            'ip' => $request->ip(),
            'service_id' => $request->service_id,
            'time' => now()
        ]);

        // Validation
        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
        ]);

        Log::info('Validation réussie', [
            'ip' => $request->ip(),
            'service_id' => $validated['service_id']
        ]);

        // Vérification si un ticket existe déjà pour ce service/IP aujourd'hui
        $ticket = Ticket::where('service_id', $validated['service_id'])
            ->where('ip_address', $request->ip())
            ->whereDate('created_at', today())
            ->first();

        if ($ticket) {
            Log::info('Ticket existant trouvé, redirection vers le ticket', [
                'ticket_id' => $ticket->id,
                'numero' => $ticket->numero,
                'service_id' => $ticket->service_id,
                'ip' => $ticket->ip_address
            ]);

            // Ajouter ce ticket dans la session pour autoriser l'affichage
            $this->addTicketToSession($ticket->id);

            return redirect()->route('ticket.show', $ticket)
                ->with('info', 'Vous avez déjà un ticket pour ce service aujourd’hui.');
        }

        // Création d’un nouveau ticket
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

            // Ajouter le ticket créé dans la session
            $this->addTicketToSession($ticket->id);

            Log::info('Ticket final enregistré', [
                'ticket_id' => $ticket->id,
                'numero' => $ticket->numero,
                'service_id' => $ticket->service_id
            ]);

            return redirect()->route('ticket.show', $ticket)
                ->with('success', 'Ticket créé avec succès !');

            // Ajouter à la session que ce ticket a été pris
            $ticketsTaken = session()->get('tickets_taken', []);
            if (!in_array($ticket->id, $ticketsTaken)) {
                $ticketsTaken[] = $ticket->id;
                session()->put('tickets_taken', $ticketsTaken);
            }
        } catch (\Throwable $e) {

            Log::error('Erreur lors de la création du ticket', [
                'ip' => $request->ip(),
                'service_id' => $validated['service_id'] ?? null,
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('ticket.create')
                ->with('error', 'Une erreur est survenue.');
        }
    }

    public function show(Ticket $ticket, Request $request)
    {
        // Vérification que l'utilisateur a bien pris ce ticket
        $ticketsTaken = session()->get('tickets_taken', []);
        if (!in_array($ticket->id, $ticketsTaken)) {
            Log::warning('Accès non autorisé au ticket via URL directe', [
                'ticket_id' => $ticket->id,
                'ip' => $request->ip()
            ]);

            return redirect()->route('ticket.create')
                ->with('error', 'Vous ne pouvez pas accéder à ce ticket.');
        }

        // Bloquer le cache navigateur pour empêcher retour arrière
        $response = response()->view('ticket.show', compact('ticket'));
        return $response->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    // Méthode helper pour enregistrer les tickets dans la session
    private function addTicketToSession(int $ticketId)
    {
        $ticketsTaken = session()->get('tickets_taken', []);
        if (!in_array($ticketId, $ticketsTaken)) {
            $ticketsTaken[] = $ticketId;
            session()->put('tickets_taken', $ticketsTaken);
            Log::info('Ticket ajouté à la session', [
                'ticket_id' => $ticketId
            ]);
        }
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
