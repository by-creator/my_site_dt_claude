@extends('layouts.app')

@section('content')
<style>
    body {
        background: #f5f7fb;
    }

    .ticket-container {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .ticket-card {
        background: #ffffff;
        border-radius: 24px;
        padding: 50px 40px;
        max-width: 500px;
        width: 100%;
        text-align: center;
        box-shadow: 0 20px 45px rgba(0,0,0,.08);
    }

    .ticket-title {
        font-size: 28px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 25px;
    }

    .ticket-number {
        font-size: 96px;
        font-weight: 800;
        color: #1e40af;
        margin: 30px 0;
        letter-spacing: 3px;
    }

    .ticket-info {
        font-size: 16px;
        color: #64748b;
        margin-bottom: 30px;
    }

    .ticket-actions {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .ticket-actions a {
        padding: 14px;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        text-decoration: none;
        display: block;
    }

    .btn-primary {
        background: #4f46e5;
        color: #ffffff;
    }

    .btn-primary:hover {
        background: #4338ca;
    }

    .btn-secondary {
        background: #e5e7eb;
        color: #1e293b;
    }

    .btn-secondary:hover {
        background: #d1d5db;
    }

    @media (max-width: 480px) {
        .ticket-number {
            font-size: 72px;
        }
    }
</style>

<div class="ticket-container">
    <div class="ticket-card">

        <div class="ticket-title">🎟️ Votre ticket</div>

        <div class="ticket-number">
            {{ $ticket->code }}
        </div>

        <div class="ticket-info">
            Merci de patienter.<br>
            Votre numéro sera appelé à l’écran.
        </div>

        <div class="ticket-actions">
            <a href="{{ route('ticket.create') }}" class="btn-primary">
                ➕ Prendre un autre ticket
            </a>

            {{--
            <a href="{{ route('public.screen') }}" class="btn-secondary">
                👀 Voir l’écran d’appel
            </a>--}}
        </div>

    </div>
</div>
@endsection
