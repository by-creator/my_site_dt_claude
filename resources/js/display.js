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

        // 👉 une seule exécution après le ding
        audio.addEventListener(
            "ended",
            () => {
                console.log("🗣️ Ding terminé → lancement voix");

                if (!speechUnlocked || !("speechSynthesis" in window)) return;

                const msg = new SpeechSynthesisUtterance(text);

                // 🇫🇷 Paramètres voix FR clairs
                msg.lang = "fr-FR";
                msg.rate = 0.85;
                msg.pitch = 1.0;
                msg.volume = 1.0;

                const voices = speechSynthesis.getVoices();
                const frVoice =
                    voices.find(
                        (v) =>
                            v.lang === "fr-FR" &&
                            v.name.toLowerCase().includes("female")
                    ) || voices.find((v) => v.lang === "fr-FR");

                if (frVoice) {
                    msg.voice = frVoice;
                    console.log("🎙️ Voix utilisée :", frVoice.name);
                }

                speechSynthesis.speak(msg);
            },
            { once: true }
        );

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

    channel.bind("TicketCalled", (data) => {
        console.log("📣 TicketCalled", data);

        currentCall = data;

        // 🖥️ AFFICHAGE PERMANENT (UNE SEULE LIGNE)
        agentLine.innerText = `Agent — Guichet ${data.agent}`;
        clientLine.innerText = `Client — ${data.code}`;

        // Lecture vocale lisible
        const readableCode = data.code.replace("-", " ");
        const text = `Le client ${readableCode}. Veuillez vous présenter au guichet ${data.agent}.`;

        playDingThenSpeak(text);
    });

    channel.bind("TicketClosed", () => {
        console.log("✅ TicketClosed");

        currentCall = null;

        // 🔁 ÉTAT NEUTRE PERMANENT
        agentLine.innerText = "Agent —";
        clientLine.innerText = "Client —";
    });

    /* ===============================
       🔓 DÉBLOCAGE AUDIO (1 SEUL CLIC)
       =============================== */
    document.addEventListener(
        "click",
        () => {
            if (audioUnlocked) return;

            audio
                .play()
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
