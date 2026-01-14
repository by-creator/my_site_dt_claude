@extends('layouts.app')

@section('content')
<h2>👨‍💼 Agent : {{ $agent->name }}</h2>

<form method="POST" action="{{ route('ticket.call', $agent) }}">
    @csrf
    <button class="btn btn-primary">📣 Appeler prochain ticket</button>
</form>

<hr>

<h4>⏳ Tickets en attente</h4>
<ul>
@foreach($waitingTickets as $t)
    <li>{{ $t->code }}</li>
@endforeach
</ul>

@if($currentTicket)
<div class="card p-3 mb-3">
    <h4>🎫 Ticket en cours : {{ $currentTicket->code }}</h4>

    <form method="POST" action="{{ route('ticket.rappel', $currentTicket) }}">
        @csrf
        <button class="btn btn-warning">🔔 Rappel</button>
    </form>

    <form method="POST" action="{{ route('ticket.absent', $currentTicket) }}">
        @csrf
        <button class="btn btn-danger">❌ Absent</button>
    </form>

    <form method="POST" action="{{ route('ticket.incomplet', $currentTicket) }}">
        @csrf
        <button class="btn btn-secondary">⚠️ Incomplet</button>
    </form>

    <form method="POST" action="{{ route('ticket.termine', $currentTicket) }}">
        @csrf
        <button class="btn btn-success">✅ Terminé</button>
    </form>
</div>
@endif

@endsection
