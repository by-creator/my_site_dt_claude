@extends('layouts.app')

@section('content')
<style>
    body {
        background: #f5f7fb;
    }

    .ticket-page {
        min-height: 100vh;
        padding: 40px 20px;
        text-align: center;
        position: relative;
    }

    .ticket-page h1 {
        font-size: 36px;
        font-weight: 700;
        margin-bottom: 40px;
        color: #1e293b;
    }

    .ticket-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 30px;
        max-width: 700px;
        margin: 0 auto;
    }

    .ticket-card {
        background: white;
        border-radius: 20px;
        padding: 50px 30px;
        cursor: pointer;
        transition: all .25s ease;
        border: 1px solid #e5e7eb;
        box-shadow: 0 10px 25px rgba(0, 0, 0, .05);
        display: flex;
        align-items: center;
        gap: 30px;
    }

    .ticket-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, .08);
        border-color: #6366f1;
    }

    .icon {
        width: 80px;
        height: 80px;
        background: #6366f1;
        color: white;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 40px;
        flex-shrink: 0;
    }

    .ticket-title {
        text-align: left;
        font-size: 20px;
        color: #475569;
    }

    .ticket-title strong {
        display: block;
        font-size: 26px;
        margin-top: 6px;
        color: #0f172a;
    }

    .ticket-card form {
        display: none;
    }

    /* Overlay pour bloquer la page après clic */
    #overlay {
        position: fixed;
        top:0;
        left:0;
        width:100%;
        height:100%;
        background: rgba(255,255,255,0.9);
        z-index: 9999;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 24px;
        color: #1e293b;
        display: none;
    }

    @media (max-width: 600px) {
        .ticket-card {
            padding: 40px 20px;
        }

        .icon {
            width: 64px;
            height: 64px;
            font-size: 32px;
        }

        .ticket-title strong {
            font-size: 22px;
        }
    }
</style>

<div class="ticket-page" id="ticketPage">
    <h1>Choisissez un ticket</h1>

    <div class="ticket-grid">
        @foreach ($services as $service)
            <div class="ticket-card" onclick="openTicket(this)">
                <div class="icon">
                    @switch(strtolower($service->name))
                        @case('validation') 📄 @break
                        @case('facturation') 💳 @break
                        @case('caisse') 💰 @break
                        @default 📦 @break
                    @endswitch
                </div>

                <div class="ticket-title">
                    Ticket pour
                    <strong>{{ $service->name }}</strong>
                </div>

                <form method="POST" action="{{ route('ticket.store') }}" target="_blank">
                    @csrf
                    <input type="hidden" name="service_id" value="{{ $service->id }}">
                    <input type="hidden" name="token" value="{{ $formToken }}">
                </form>
            </div>
        @endforeach
    </div>
</div>

<div id="overlay">Votre ticket est en cours d’ouverture…</div>

<script>
function openTicket(card) {
    const form = card.querySelector('form');

    // ⚡ Bloquer la page
    document.getElementById('overlay').style.display = 'flex';
    document.getElementById('ticketPage').style.pointerEvents = 'none';

    // ⚡ Supprimer l’historique de navigation
    history.replaceState(null, '', location.href);

    // ⚡ Créer une requête POST vers un nouvel onglet
    const newWindow = window.open('', '_blank');
    if (!newWindow) {
        alert('Merci d’autoriser les popups pour continuer.');
        return;
    }

    const tempForm = document.createElement('form');
    tempForm.method = 'POST';
    tempForm.action = form.action;
    tempForm.target = newWindow.name;

    // Copier les inputs
    form.querySelectorAll('input').forEach(input => {
        const clone = input.cloneNode();
        tempForm.appendChild(clone);
    });

    document.body.appendChild(tempForm);
    tempForm.submit();
    document.body.removeChild(tempForm);
}

// ⚡ Empêcher le back navigateur de revenir sur cette page
window.addEventListener('popstate', function (event) {
    window.history.forward();
});
</script>
@endsection