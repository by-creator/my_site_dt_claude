<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Ticket;
use App\Models\ScanToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;

class TicketController extends Controller
{
    // Vérifie si l'heure actuelle est dans la plage ouverte
    private function isOpen()
    {
        $now = now();
        return $now->between(now()->setTime(8, 0), now()->setTime(17, 0));
    }

    // Page de création de ticket
    public function create(Request $request)
    {

        // Vérifier si la borne est ouverte
        if (!$this->isOpen()) {
            // ⚡ hors des heures d'ouverture → message d'info ou redirection
            return redirect('/')->with('info', 'La borne est ouverte de 8h à 17h uniquement.');
        }

        // 🔹 Récupérer le token depuis l'URL ou la session
        $tokenValue = $request->query('token', session('scan_token'));

        Log::info('Token check', [
            'token_from_query' => $request->query('token'),
            'token_from_session' => session('scan_token'),
            'now' => now(),
        ]);

        // 🔹 Vérifier le token en base
        $scanToken = ScanToken::where('token', $tokenValue)
            ->where('used', false)
            ->where('expires_at', '>', now())
            ->first();

        if (!$scanToken) {
            Log::warning('Token invalide ou expiré', ['token' => $tokenValue]);
            abort(403, 'Token invalide ou déjà utilisé');
        }

        // 🔹 Stocker le token dans la session pour store()
        session(['scan_token' => $tokenValue]);

        Log::info('Token valide, affichage page ticket.create', [
            'token' => $scanToken->token,
            'expires_at' => $scanToken->expires_at
        ]);

        return view('ticket.create', [
            'services' => Service::all(),
            'formToken' => $tokenValue
        ]);
    }

    // Stocke un ticket
    public function store(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'token' => 'required'
        ]);

        Log::info('Store ticket request', [
            'service_id' => $request->service_id,
            'token' => $request->token,
            'ip' => $request->ip()
        ]);

        DB::beginTransaction();

        try {
            // 🔹 Vérifier le token avec IP et non-utilisé
            $scanToken = ScanToken::where('token', $request->token)
                ->where('used', false)
                ->where('expires_at', '>', now())
                ->where('ip_address', $request->ip())
                ->lockForUpdate()
                ->first();

            if (!$scanToken) {
                DB::rollBack();
                Log::warning('Token invalide ou expiré lors du store', [
                    'token' => $request->token,
                    'ip' => $request->ip(),
                ]);
                return redirect()->route('ticket.scan')
                    ->with('error', 'Token invalide ou déjà utilisé.');
            }

            // 🔹 Marquer le token comme utilisé
            $scanToken->update(['used' => true]);

            // 🔹 Numérotation du ticket
            $lastNumero = Ticket::where('service_id', $request->service_id)
                ->lockForUpdate()
                ->max('numero');

            $ticket = Ticket::create([
                'service_id' => $request->service_id,
                'numero'     => ((int)$lastNumero) + 1,
                'statut'     => Ticket::EN_ATTENTE,
                'ip_address' => $request->ip(),
            ]);

            DB::commit();

            Log::info('Ticket créé avec succès', [
                'ticket_id' => $ticket->id,
                'token' => $scanToken->token
            ]);

            return redirect()->route('ticket.show', $ticket->id);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création du ticket', [
                'message' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    // Affiche le ticket
    public function show(Ticket $ticket, Request $request)
    {
        Log::info('Afficher ticket', [
            'ticket_id' => $ticket->id,
            'request_ip' => $request->ip(),
            'ticket_ip' => $ticket->ip_address,
        ]);

        // 🔹 Vérifier que l'IP correspond
        if ($ticket->ip_address !== $request->ip()) {
            Log::warning('Accès ticket interdit: IP non correspondante', [
                'ticket_id' => $ticket->id,
                'ticket_ip' => $ticket->ip_address,
                'request_ip' => $request->ip()
            ]);
            abort(403);
        }

        return response()
            ->view('ticket.show', compact('ticket'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    // Helper pour stocker les tickets dans la session
    private function addTicketToSession(int $ticketId)
    {
        $ticketsTaken = session()->get('tickets_taken', []);
        if (!in_array($ticketId, $ticketsTaken)) {
            $ticketsTaken[] = $ticketId;
            session()->put('tickets_taken', $ticketsTaken);
            Log::info('Ticket ajouté à la session', ['ticket_id' => $ticketId]);
        }
    }

    // Vider la table tickets
    public function truncate()
    {
        DB::table('tickets')->truncate();
        Log::warning('Table tickets vidée');

        return redirect()->back()
            ->with('success', 'La table des tickets a été vidée avec succès.');
    }
}
