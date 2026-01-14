import "./pusher";

/* ===============================
   🔊 ÉTAT GLOBAL
   =============================== */
let audioUnlocked = false;
let speechUnlocked = false;
let currentCall = null;

/* ===============================
   🟢 INIT
   =============================== */
document.addEventListener("DOMContentLoaded", () => {
    console.log("🟢 [SCREEN] Ready");

    const agentLine = document.getElementById("agent-line");
    const clientLine = document.getElementById("client-line");
    const audio = document.getElementById("ding");

    const overlay = document.getElementById("audio-overlay");
    const enableBtn = document.getElementById("enable-sound");

    /* ===============================
       🔔 UTILITAIRE : DING → VOIX
       =============================== */
    const playDingThenSpeak = (text) => {
        if (!audioUnlocked) {
            console.log("🟡 [AUDIO] Non débloqué → ignoré");
            return;
        }

        // Stop toute voix en cours
        if ("speechSynthesis" in window) {
            speechSynthesis.cancel();
        }

        audio.currentTime = 0;

        audio.onended = () => {
            console.log("🗣️ Ding terminé → voix");

            if (!speechUnlocked || !("speechSynthesis" in window)) return;

            const msg = new SpeechSynthesisUtterance(text);

            // 🇫🇷 Paramètres voix optimisés
            msg.lang = "fr-FR";
            msg.rate = 0.85;
            msg.pitch = 1.0;
            msg.volume = 1.0;

            // 🎙️ Choix d’une voix française
            const voices = speechSynthesis.getVoices();
            const frVoice =
                voices.find(
                    (v) =>
                        v.lang === "fr-FR" &&
                        v.name.toLowerCase().includes("female")
                ) ||
                voices.find((v) => v.lang === "fr-FR");

            if (frVoice) {
                msg.voice = frVoice;
                console.log("🎙️ Voix :", frVoice.name);
            }

            speechSynthesis.speak(msg);
        };

        audio
            .play()
            .then(() => console.log("🔔 Ding joué"))
            .catch((err) => console.warn("🔴 Ding bloqué", err));
    };

    /* ===============================
       📡 PUSHER
       =============================== */
    const pusher = window.PusherInstance();
    const channel = pusher.subscribe("tickets");

    /* ===============================
       📣 APPEL CLIENT
       =============================== */
    channel.bind("TicketCalled", (data) => {
        console.log("📣 TicketCalled", data);

        currentCall = data;

        // 🖥️ Affichage permanent (UNE SEULE LIGNE)
        agentLine.innerText = `Agent — Guichet ${data.agent}`;
        clientLine.innerText = `Client — ${data.code}`;

        // Nettoyage du code (V-12 → V 12)
        const readableCode = data.code.replace("-", " ");

        const text = `Le client ${readableCode}. Veuillez vous présenter au guichet ${data.agent}.`;

        playDingThenSpeak(text);
    });

    /* ===============================
       ✅ FIN DE TRAITEMENT
       =============================== */
    channel.bind("TicketClosed", () => {
        console.log("✅ TicketClosed");

        currentCall = null;

        // 🔁 État neutre permanent
        agentLine.innerText = "Agent —";
        clientLine.innerText = "Client —";
    });

    /* ===============================
       🔓 DÉBLOCAGE AUDIO (BOUTON)
       =============================== */
    enableBtn?.addEventListener("click", () => {
        console.log("🟢 [AUDIO] Activation demandée");

        audio
            .play()
            .then(() => {
                audio.pause();
                audio.currentTime = 0;

                audioUnlocked = true;
                speechUnlocked = true;

                console.log("🔊 Audio + voix débloqués");

                // ✅ FERMETURE DU POPUP
                overlay?.classList.add("hidden");

                // Sécurité UX
                enableBtn.disabled = true;
            })
            .catch((err) => {
                console.warn("🔴 Déblocage audio refusé", err);
            });
    });
});
