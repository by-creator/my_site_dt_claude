<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Ticket;
use App\Models\ScanToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    /**
     * Vérifie si la borne est ouverte
     */
    private function isOpen()
    {
        $now = now();
        return $now->between(now()->setTime(8, 0), now()->setTime(17, 0));
    }

    /**
     * Affiche la page de création du ticket
     */
    public function create(Request $request)
    {

    // Vérifier si la borne est ouverte
    if (!$this->isOpen()) {
        // ⚡ hors des heures d'ouverture → message d'info ou redirection
        return redirect('/')->with('info', 'La borne est ouverte de 8h à 17h uniquement.');
    }

    
        $tokenValue = $request->query('token') ?? session('scan_token');
        Log::info('Token check', [
            'token_from_query' => $request->query('token'),
            'token_from_session' => session('scan_token'),
            'now' => now()->toDateTimeString()
        ]);

        $scanToken = ScanToken::where('token', $tokenValue)
            ->where('used', false)
            ->where('expires_at', '>', now())
            ->first();

        if (!$scanToken) {
            Log::warning('Token invalide ou expiré', [
                'token' => $tokenValue,
            ]);
            abort(403, 'Token invalide ou déjà utilisé');
        }

        // Stocker en session pour store()
        session(['scan_token' => $tokenValue]);

        Log::info('Token valide, affichage page ticket.create', [
            'token' => $tokenValue,
            'expires_at' => $scanToken->expires_at
        ]);

        return view('ticket.create', [
            'services' => Service::all(),
            'formToken' => $tokenValue,
        ]);
    }

    /**
     * Stocke un ticket
     */
    public function store(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'token' => 'required',
        ]);

        Log::info('Store ticket request', [
            'service_id' => $request->service_id,
            'token' => $request->token,
            'ip' => $request->ip()
        ]);

        DB::beginTransaction();

        try {
            $scanToken = ScanToken::where('token', $request->token)
                ->where('used', false)
                ->where('expires_at', '>', now())
                ->where('ip_address', $request->ip())
                ->lockForUpdate()
                ->first();

            if (!$scanToken) {
                DB::rollBack();
                Log::warning('Token invalide ou déjà utilisé au moment du store', [
                    'token' => $request->token,
                    'ip' => $request->ip(),
                    'now' => now()->toDateTimeString()
                ]);
                return redirect('/scan')->with('error', 'Token invalide ou déjà utilisé.');
            }

            // Marquer le token comme utilisé
            $scanToken->update(['used' => true]);

            // Numérotation du ticket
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
                'token' => $request->token
            ]);

            return redirect()->route('ticket.show', $ticket);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Erreur création ticket', [
                'message' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Affiche le ticket
     */
    public function show(Ticket $ticket, Request $request)
    {
        Log::info('Afficher ticket', [
            'ticket_id' => $ticket->id,
            'request_ip' => $request->ip(),
            'ticket_ip' => $ticket->ip_address
        ]);

        if ($ticket->ip_address !== $request->ip()) {
            abort(403);
        }

        return response()
            ->view('ticket.show', compact('ticket'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function truncate()
    {
        DB::table('tickets')->truncate();
        Log::info('Table tickets vidée');
        return redirect()->back()->with('success', 'La table des tickets a été vidée avec succès.');
    }
}