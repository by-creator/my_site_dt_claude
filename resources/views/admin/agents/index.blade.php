@extends('layouts.app')

@section('content')
@include('admin.partials.list-style')

<div class="admin-container">
    <div class="card">
        <div class="header">
            <h2>👨‍💼 Agents</h2>
            <a href="{{ route('agents.create') }}" class="btn btn-primary">
                ➕ Nouvel agent
            </a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Nom du guichet</th>
                    <th>Infos du guichet</th>
                    <th>Service</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach($agents as $agent)
                <tr>
                    <td>{{ $agent->name }}</td>
                    <td>{{ $agent->info }}</td>
                    <td>{{ $agent->service->name }}</td>
                    <td class="actions">
                        <a href="{{ route('agents.edit', $agent) }}" class="btn btn-warning">✏️</a>
                        <form method="POST" action="{{ route('agents.destroy', $agent) }}" style="display:inline">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger">🗑️</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
