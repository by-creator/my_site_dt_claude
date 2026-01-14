@extends('layouts.app')

@section('content')
<style>
    body { background: #f5f7fb; }

    .form-container {
        max-width: 500px;
        margin: auto;
        padding: 40px 20px;
    }

    .card {
        background: white;
        border-radius: 20px;
        padding: 40px;
        box-shadow: 0 15px 35px rgba(0,0,0,.06);
    }

    label {
        font-weight: 600;
        margin-bottom: 6px;
        display: block;
    }

    input {
        width: 100%;
        padding: 12px;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        margin-bottom: 20px;
    }

    .actions {
        display: flex;
        gap: 10px;
    }

    .btn {
        padding: 12px;
        border-radius: 10px;
        font-weight: 600;
        text-decoration: none;
        border: none;
        width: 100%;
    }

    .btn-primary { background: #4f46e5; color: white; }
    .btn-secondary { background: #e5e7eb; color: #1e293b; }
</style>

<div class="form-container">
    <div class="card">
        <h2>{{ isset($service) ? '✏️ Modifier le service' : '➕ Nouveau service' }}</h2>

        <form method="POST"
              action="{{ isset($service) ? route('services.update',$service) : route('services.store') }}">
            @csrf
            @isset($service) @method('PUT') @endisset

            <label>Nom du service</label>
            <input name="name" value="{{ $service->name ?? '' }}" required>

            <label>Préfixe</label>
            <input name="prefix" value="{{ $service->prefix ?? '' }}" required>

            <div class="actions">
                <button class="btn btn-primary">
                    {{ isset($service) ? 'Mettre à jour' : 'Créer' }}
                </button>
                <a href="{{ route('services.index') }}" class="btn btn-secondary">
                    Annuler
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
