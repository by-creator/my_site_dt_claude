@extends('layouts.app')

@section('content')
<style>
    body { background: #f5f7fb; }

    .dashboard-container {
        max-width: 1200px;
        margin: auto;
        padding: 30px 20px;
    }

    .dashboard-title {
        font-size: 32px;
        font-weight: 800;
        color: #1e293b;
        margin-bottom: 30px;
    }

    /* ===== KPI ===== */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }

    .kpi-card {
        background: white;
        border-radius: 20px;
        padding: 25px;
        box-shadow: 0 15px 35px rgba(0,0,0,.06);
    }

    .kpi-card h6 {
        font-size: 14px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 10px;
        text-transform: uppercase;
    }

    .kpi-card h2 {
        font-size: 36px;
        font-weight: 800;
        margin: 0;
        color: #1e40af;
    }

    /* ===== TABLE ===== */
    .table-card {
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 15px 35px rgba(0,0,0,.06);
    }

    .table-card h4 {
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 20px;
        color: #1e293b;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th, td {
        padding: 14px;
        text-align: left;
    }

    th {
        background: #f1f5f9;
        color: #475569;
        font-weight: 600;
    }

    tr:not(:last-child) td {
        border-bottom: 1px solid #e5e7eb;
    }

    td {
        color: #334155;
    }
</style>

<div class="dashboard-container">

    <div class="dashboard-title">📊 Dashboard</div>

    {{-- ===== KPI ===== --}}
    <div class="kpi-grid">
        <div class="kpi-card">
            <h6>Total tickets</h6>
            <h2>{{ $total }}</h2>
        </div>

        <div class="kpi-card">
            <h6>En attente</h6>
            <h2>{{ $waiting }}</h2>
        </div>

        <div class="kpi-card">
            <h6>En cours</h6>
            <h2>{{ $inProgress }}</h2>
        </div>

        <div class="kpi-card">
            <h6>Durée moyenne (sec)</h6>
            <h2>{{ number_format($avgTime ?? 0, 0) }}</h2>
        </div>
    </div>

    {{-- ===== TABLE ===== --}}
    <div class="table-card">
        <h4>📈 Performance des agents</h4>

        <table>
            <thead>
                <tr>
                    <th>Agent</th>
                    <th>Tickets traités</th>
                    <th>Temps moyen (sec)</th>
                </tr>
            </thead>
            <tbody>
            @foreach($agents as $agent)
                <tr>
                    <td>{{ $agent->name }}</td>
                    <td>{{ $agent->tickets_count }}</td>
                    <td>{{ number_format($agent->avg_time ?? 0, 0) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

</div>
@endsection
