<nav class="navbar">
    <div class="navbar-left">
        <span class="brand">Gestion File d’attente</span>
    </div>

    <div class="navbar-links">

        <a href="{{ route('dashboard') }}"
           class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            📊 Dashboard
        </a>

        <a href="{{ route('dashboard.tickets-detail') }}"
           class="{{ request()->routeIs('dashboard.tickets-detail') ? 'active' : '' }}">
            🎫 Tickets
        </a>

        <a href="{{ route('services.index') }}"
           class="{{ request()->routeIs('services.*') ? 'active' : '' }}">
            🛎️ Services
        </a>

        <a href="{{ route('agents.index') }}"
           class="{{ request()->routeIs('agents.*') ? 'active' : '' }}">
            👨‍💼 Agents
        </a>

        

    </div>
</nav>
