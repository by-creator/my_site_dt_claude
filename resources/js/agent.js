import "./pusher";

document.addEventListener("DOMContentLoaded", () => {
    console.log("🟢 [AGENT] Dashboard ready");

    /* ===============================
       🔐 CSRF
       =============================== */
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (!csrfMeta) {
        console.error("❌ CSRF token introuvable");
        return;
    }
    const csrf = csrfMeta.content;

    /* ===============================
       🎟️ ÉTAT COURANT
       =============================== */
    const currentClientEl = document.getElementById("current-client");
    let currentTicketId = currentClientEl?.dataset.ticketId || null;

    console.log("🎯 Ticket initial :", currentTicketId ?? "aucun");

    /* ===============================
       📡 PUSHER (CANAL AGENT UNIQUEMENT)
       =============================== */
    const pusher = window.PusherInstance();
    const agentId = window.AGENT_CONFIG.agentId;

    const channel = pusher.subscribe("agent." + agentId);

    channel.bind("TicketCalled", (data) => {
        console.log("📣 [AGENT] TicketCalled POUR MOI", data);

        const counter = document.getElementById("waiting-count");
        if (counter) {
            counter.innerText = Math.max(0, Number(counter.innerText) - 1);
        }

        currentTicketId = data.id;

        currentClientEl.innerText = data.code;
        currentClientEl.dataset.ticketId = data.id;

        console.log("✅ Écran mis à jour pour le ticket");
    });

    channel.bind("TicketCreated", (data) => {
        console.log("🎟️ TicketCreated reçu", data);

        const counter = document.getElementById("waiting-count");
        if (!counter) return;

        const myServiceId = Number(counter.dataset.serviceId);

        // 🔒 Ne compter QUE les tickets du service de l’agent
        if (data.service_id !== myServiceId) {
            console.log("ℹ️ Ticket ignoré (autre service)");
            return;
        }

        const current = Number(counter.innerText);
        counter.innerText = current + 1;

        console.log("➕ Client en attente affiché");
    });

    channel.bind("TicketClosed", (data) => {
        console.log("✅ TicketClosed reçu", data);

        // 🔒 IMPORTANT : ne réagir QUE si c’est le ticket de CET agent
        if (!currentTicketId || data.id !== Number(currentTicketId)) {
            console.log("ℹ️ TicketClosed ignoré (pas mon ticket)");
            return;
        }

        console.log("🧹 [AGENT] Réinitialisation écran");

        // 1️⃣ Reset état JS
        currentTicketId = null;

        // 2️⃣ Reset UI
        const el = document.getElementById("current-client");
        if (el) {
            el.innerText = "—";
            el.dataset.ticketId = "";
        }
    });

    /* ===============================
       🎛️ ACTIONS AGENT
       =============================== */
    document.addEventListener("click", (e) => {
        const button = e.target.closest(".agent-action");
        if (!button) return;

        const action = button.dataset.action;
        let url = null;

        console.log(`🟡 [AGENT] Click "${action}"`);

        switch (action) {
            case "call":
                url = window.AGENT_CONFIG.callUrl;
                break;

            case "rappel":
                if (!currentTicketId) {
                    alert("Aucun ticket en cours");
                    return;
                }
                url = window.AGENT_CONFIG.rappelUrl;
                break;

            case "termine":
            case "incomplet":
            case "absent":
                if (!currentTicketId) {
                    alert("Aucun ticket en cours");
                    return;
                }
                url = window.AGENT_CONFIG.closeUrlTemplate
                    .replace("{ticket}", currentTicketId)
                    .replace("{status}", action);
                break;

            default:
                return;
        }

        if (
            ["termine", "absent", "incomplet"].includes(action) &&
            !currentTicketId
        ) {
            alert("Aucun ticket en cours pour cet agent");
            return;
        }

        fetch(url, {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": csrf,
                Accept: "application/json",
            },
        })
            .then((res) => res.json())
            .then((data) => {
                console.log(`🟢 [AGENT] ${action} OK`, data);

                // ⚠️ Sécurité UX : reset immédiat local
                if (action !== "call" && action !== "rappel") {
                    currentTicketId = null;

                    const el = document.getElementById("current-client");
                    if (el) {
                        el.innerText = "—";
                        el.dataset.ticketId = "";
                    }
                }
            });
    });
});
