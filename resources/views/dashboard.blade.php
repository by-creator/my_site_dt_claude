@extends('layouts.app')

@section('content')
    <style>
        body {
            background: #f5f7fb;
        }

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
            box-shadow: 0 15px 35px rgba(0, 0, 0, .06);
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
            box-shadow: 0 15px 35px rgba(0, 0, 0, .06);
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

        th,
        td {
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

        <div class="dashboard-title">📊 Informations générales</div>

       {{-- ===============================
   📊 STATUTS PAR SERVICE
   =============================== --}}
<div class="row mb-4">
    @foreach ($statsByService as $service)
        <div class="col-12 mb-3">
            <h5 class="fw-bold text-primary">
                {{ $service->name }}
            </h5>

            <div class="row g-3">
                <div class="col">
                    <div class="card text-center border-secondary">
                        <div class="card-body">
                            <small>En attente</small>
                            <h4>{{ $service->en_attente }}</h4>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center border-warning">
                        <div class="card-body">
                            <small>En cours</small>
                            <h4>{{ $service->en_cours }}</h4>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center border-success">
                        <div class="card-body">
                            <small>Terminés</small>
                            <h4>{{ $service->termine }}</h4>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center border-info">
                        <div class="card-body">
                            <small>Incomplets</small>
                            <h4>{{ $service->incomplet }}</h4>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card text-center border-danger">
                        <div class="card-body">
                            <small>Absents</small>
                            <h4>{{ $service->absent }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>


    </div>
@endsection
