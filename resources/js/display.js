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
       📡 PUSHER
       =============================== */
    const pusher = window.PusherInstance();
    const channel = pusher.subscribe("tickets");

    channel.bind("TicketCalled", (data) => {
        console.log("📣 TicketCalled", data);

        currentCall = data;

        agentLine.innerText = `Agent Guichet ${data.agent}`;
        clientLine.innerText = `Client ${data.code}`;

        // 🔔 Son
        if (audioUnlocked) {
            audio.currentTime = 0;
            audio.play().catch(() => {});
        }

        // 🗣️ Voix
        // 🗣️ Voix
        if (speechUnlocked && "speechSynthesis" in window) {
            speechSynthesis.cancel();

            // Nettoyage du code ticket (V-12 → V 12)
            const readableCode = data.code.replace("-", " ");

            // Phrase claire + pause naturelle
            const text = `Le client ${readableCode}. Veuillez vous présenter au guichet ${data.agent}.`;

            const msg = new SpeechSynthesisUtterance(text);

            // 🇫🇷 Paramètres optimisés FR
            msg.lang = "fr-FR";
            msg.rate = 0.85; // plus lent = plus clair
            msg.pitch = 1.0; // voix naturelle
            msg.volume = 1.0;

            // 🎙️ Choix d’une vraie voix française si dispo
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
        }
    });

    channel.bind("TicketClosed", (data) => {
        console.log("✅ TicketClosed", data);

        // 🔁 Retour état vide
        currentCall = null;
        agentLine.innerText = "Agent —";
        clientLine.innerText = "Client —";
    });

    /* ===============================
       🔓 AUDIO (interaction utilisateur)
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
                    console.log("🔊 Audio débloqué");
                })
                .catch(() => {});
        },
        { once: true }
    );
});
