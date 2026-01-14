import "./pusher";

let audioUnlocked = false;
let speechUnlocked = false;
let currentCall = null;

document.addEventListener("DOMContentLoaded", () => {
    console.log("🟢 [SCREEN] Ready");

    const agentLine = document.getElementById("agent-line");
    const clientLine = document.getElementById("client-line");
    const audio = document.getElementById("ding");

    /* ===============================
       🔔 UTILITAIRE : DING → VOIX
       =============================== */
    const playDingThenSpeak = (text) => {
        if (!audioUnlocked) {
            console.log("🟡 [AUDIO] Audio non débloqué");
            return;
        }

        // Stop toute synthèse en cours
        if ("speechSynthesis" in window) {
            speechSynthesis.cancel();
        }

        audio.currentTime = 0;

        audio.onended = () => {
            console.log("🗣️ Ding terminé → lancement voix");

            if (!speechUnlocked || !("speechSynthesis" in window)) return;

            const msg = new SpeechSynthesisUtterance(text);

            // 🇫🇷 Paramètres voix FR clairs
            msg.lang = "fr-FR";
            msg.rate = 0.85;
            msg.pitch = 1.0;
            msg.volume = 1.0;

            // 🎙️ Sélection voix française si dispo
            const voices = speechSynthesis.getVoices();
            const frVoice =
                voices.find(v => v.lang === "fr-FR" && v.name.toLowerCase().includes("female"))
                || voices.find(v => v.lang === "fr-FR");

            if (frVoice) {
                msg.voice = frVoice;
                console.log("🎙️ Voix utilisée :", frVoice.name);
            }

            speechSynthesis.speak(msg);
        };

        audio.play()
            .then(() => console.log("🔔 Ding joué"))
            .catch(err => console.warn("🔴 Ding bloqué", err));
    };

    /* ===============================
       📡 PUSHER
       =============================== */
    const pusher = window.PusherInstance();
    const channel = pusher.subscribe("tickets");

    channel.bind("TicketCalled", (data) => {
        console.log("📣 TicketCalled", data);

        currentCall = data;

        // 🖥️ Affichage permanent (1 seule ligne)
        agentLine.innerText = `Agent — Guichet ${data.agent}`;
        clientLine.innerText = `Client — ${data.code}`;

        // Nettoyage du code ticket (V-12 → V 12)
        const readableCode = data.code.replace("-", " ");

        // Phrase claire avec pauses naturelles
        const text =
            `Le client ${readableCode}. Veuillez vous présenter au guichet ${data.agent}.`;

        playDingThenSpeak(text);
    });

    channel.bind("TicketClosed", () => {
        console.log("✅ TicketClosed");

        currentCall = null;

        // 🔁 Retour état neutre (PERMANENT)
        agentLine.innerText = "Agent —";
        clientLine.innerText = "Client —";
    });

    /* ===============================
       🔓 DÉBLOCAGE AUDIO (1 CLIC)
       =============================== */
    document.addEventListener(
        "click",
        () => {
            if (audioUnlocked) return;

            audio.play()
                .then(() => {
                    audio.pause();
                    audio.currentTime = 0;
                    audioUnlocked = true;
                    speechUnlocked = true;
                    console.log("🔊 Audio + voix débloqués");
                })
                .catch(() => {});
        },
        { once: true }
    );
});
