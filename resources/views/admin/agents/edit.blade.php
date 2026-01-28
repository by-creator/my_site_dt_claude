@extends('layouts.app')

@section('content')
@include('admin.partials.form-style')

<div class="form-container">
    <div class="card">
        <h2>{{ isset($agent) ? '✏️ Modifier l’agent' : '➕ Nouvel agent' }}</h2>

        <form method="POST"
              action="{{ isset($agent) ? route('agents.update',$agent) : route('agents.store') }}">
            @csrf
            @isset($agent) @method('PUT') @endisset

            <label>Nom du guichet</label>
            <input name="name" value="{{ $agent->name ?? '' }}" required>

            <label>Infos du guichet</label>
            <input name="info" value="{{ $agent->info ?? '' }}" required>
            
            <label>Service</label>
            <select name="service_id" required>
                @foreach($services as $service)
                    <option value="{{ $service->id }}"
                        @isset($agent)
                            @if($agent->service_id === $service->id) selected @endif
                        @endisset>
                        {{ $service->name }}
                    </option>
                @endforeach
            </select>

            <div class="actions">
                <button class="btn btn-primary">
                    {{ isset($agent) ? 'Mettre à jour' : 'Créer' }}
                </button>
              
                <a href="{{ route('agents.index') }}" class="btn btn-secondary">
                    Annuler
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
