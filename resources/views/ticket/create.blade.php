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
        }

        .ticket-page h1 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 40px;
            color: #1e293b;
        }

        /* ===== GRILLE 1x1 ===== */
        .ticket-grid {
            display: grid;
            grid-template-columns: 1fr;
            /* 1 colonne */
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

        /* Formulaire invisible */
        .ticket-card form {
            display: none;
        }

        /* Mobile / borne */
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

    <div class="ticket-page">
        <h1>Choisissez un ticket</h1>

        <div class="ticket-grid">

            @foreach ($services as $service)
                <div class="ticket-card" onclick="this.querySelector('form').submit()">

                    <div class="icon">
                        @switch(strtolower($service->name))
                            @case('validation')
                                📄
                            @break

                            @case('facturation')
                                💳
                            @break

                            @case('caisse')
                                💰
                            @break

                            @default
                                📦
                        @endswitch
                    </div>

                    <div class="ticket-title">
                        Ticket pour
                        <strong>{{ $service->name }}</strong>
                    </div>

                    <form method="POST" action="{{ route('ticket.store') }}">
                        @csrf
                        <input type="hidden" name="service_id" value="{{ $service->id }}">
                        <input type="hidden" name="token" value="{{ $formToken }}">
                        <!-- ⚡ doit correspondre à store() -->
                    </form>
                </div>
            @endforeach

        </div>
    </div>

    @if (session('error'))
        <div class="alert alert-danger text-center">
            {{ session('error') }}
        </div>
    @endif

    @if (session('info'))
        <div class="alert alert-info text-center">
            {{ session('info') }}
        </div>
    @endif
@endsection
