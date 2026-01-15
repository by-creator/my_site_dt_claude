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
    const waitingCountEl = document.getElementById("waiting-count");

    let currentTicketId = currentClientEl?.dataset.ticketId
        ? Number(currentClientEl.dataset.ticketId)
        : null;

    console.log("🎯 Ticket initial agent :", currentTicketId ?? "aucun");

    /* ===============================
       ⚙️ CONFIG AGENT
       =============================== */
    const agentId = Number(window.AGENT_CONFIG.agentId);
    const serviceId = Number(window.AGENT_CONFIG.serviceId);

    /* ===============================
       📡 PUSHER – CANAL GLOBAL TICKETS
       =============================== */
    const pusher = window.PusherInstance();
    const channel = pusher.subscribe("tickets");

    /* ===============================
       🎟️ NOUVEAU TICKET (ATTENTE)
       =============================== */
    channel.bind("TicketCreated", (data) => {
        console.log("🎟️ TicketCreated", data);

        // 🔒 ne compter QUE les tickets du service de l’agent
        if (Number(data.service_id) !== serviceId) {
            console.log("ℹ️ Ticket ignoré (autre service)");
            return;
        }

        if (waitingCountEl) {
            waitingCountEl.innerText =
                Number(waitingCountEl.innerText) + 1;
        }

        console.log("➕ Client ajouté à l’attente");
    });

    /* ===============================
       📣 TICKET APPELÉ
       =============================== */
    channel.bind("TicketCalled", (data) => {
        console.log("📣 TicketCalled", data);

        // 🔒 afficher UNIQUEMENT si c’est MON agent
        if (Number(data.agent_id) !== agentId) {
            console.log("ℹ️ TicketCalled ignoré (autre agent)");
            return;
        }

        // 1️⃣ synchronisation état
        currentTicketId = Number(data.id);

        // 2️⃣ UI : client en cours
        if (currentClientEl) {
            currentClientEl.innerText = data.code;
            currentClientEl.dataset.ticketId = data.id;
        }

        // 3️⃣ décrémenter attente
        if (waitingCountEl) {
            waitingCountEl.innerText = Math.max(
                0,
                Number(waitingCountEl.innerText) - 1
            );
        }

        console.log("✅ Client affiché pour cet agent");
    });

    /* ===============================
       ✅ TICKET CLÔTURÉ
       =============================== */
    channel.bind("TicketClosed", (data) => {
        console.log("✅ TicketClosed", data);

        // 🔒 ne réagir QUE si c’est le ticket courant de CET agent
        if (!currentTicketId || Number(data.id) !== currentTicketId) {
            console.log("ℹ️ TicketClosed ignoré (pas mon ticket)");
            return;
        }

        // reset état
        currentTicketId = null;

        if (currentClientEl) {
            currentClientEl.innerText = "—";
            currentClientEl.dataset.ticketId = "";
        }

        console.log("🧹 Client retiré de l’écran agent");
    });

    /* ===============================
       🎛️ ACTIONS AGENT (SANS RELOAD)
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
                console.warn("❌ Action inconnue");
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
                // ⚠️ AUCUNE MAJ UI ICI
                // → la vérité vient uniquement de Pusher
            })
            .catch((err) => {
                console.error(`🔴 [AGENT] ${action} ERROR`, err);
            });
    });
});
