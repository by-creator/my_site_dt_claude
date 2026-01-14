<style>
    body { background: #f5f7fb; }

    .admin-container {
        max-width: 900px;
        margin: auto;
        padding: 30px 20px;
    }

    .card {
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 15px 35px rgba(0,0,0,.06);
    }

    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
    }

    .header h2 {
        font-weight: 700;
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

    .actions a,
    .actions button {
        margin-right: 6px;
    }

    .btn {
        padding: 8px 14px;
        border-radius: 8px;
        font-weight: 600;
        text-decoration: none;
        border: none;
        cursor: pointer;
    }

    .btn-primary { background: #4f46e5; color: white; }
    .btn-warning { background: #f59e0b; color: white; }
    .btn-danger  { background: #ef4444; color: white; }
</style>
