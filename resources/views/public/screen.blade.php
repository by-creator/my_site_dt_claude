<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Écran d’appel clients</title>
    <script src="/js/qrcode.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="pusher-key" content="{{ config('broadcasting.connections.pusher.key') }}">
    <meta name="pusher-cluster" content="{{ config('broadcasting.connections.pusher.options.cluster') }}">


    {{-- Pusher --}}
    <script src="https://js.pusher.com/8.2/pusher.min.js"></script>

    <style>
        :root {
            --bg: #f5f7fb;
            --card: #ffffff;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #1e40af;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--bg);
            font-family: "Segoe UI", Arial, sans-serif;
            color: var(--text);
        }

        .page {
            min-height: 100vh;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* ===== HEADER / MAIN CALL ===== */
        .call-card {
            background: var(--card);
            border-radius: 20px;
            padding: 60px 40px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, .06);
        }

        .guichet {
            font-size: 64px;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--primary);
        }

        .client {
            font-size: 72px;
            font-weight: 800;
        }

        /* ===== FOOTER ===== */
        .footer {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 50px;
        }

        .info-card {
            background: var(--card);
            border-radius: 16px;
            padding: 30px;
            display: flex;
            gap: 20px;
            align-items: center;
            box-shadow: 0 10px 25px rgba(0, 0, 0, .05);
        }

        .info-card img {
            width: 130px;
            height: 130px;
        }

        .info-text h4 {
            margin: 0 0 10px 0;
            font-size: 20px;
        }

        .info-text p {
            margin: 0;
            color: var(--muted);
            font-size: 16px;
        }

        .step {
            margin-top: 10px;
            font-size: 14px;
            color: var(--primary);
            font-weight: 600;
        }

        /* ===== AUDIO ICON (OPTIONNEL) ===== */
        .audio-indicator {
            position: fixed;
            top: 20px;
            left: 20px;
            font-size: 24px;
            opacity: .4;
        }


        /* ===== QR CODES ===== */
        #qr-wifi,
        #qr-ticket {
            width: 130px;
            height: 130px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ===== RESPONSIVE ===== */

        html,
        body {
            height: 100%;
            margin: 0;
        }

        .screen {
            height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #f5f7fb;
        }

        /* ===== ZONE CENTRALE ===== */
        .center-display {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .agent-line {
            font-size: 48px;
            font-weight: 700;
            color: #1e40af;
            margin-bottom: 20px;
        }

        .client-line {
            font-size: 80px;
            font-weight: 900;
            color: #020617;
        }

        /* ===== FOOTER ===== */
        .footer {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            padding: 30px;
        }

        .info-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 25px;
            display: flex;
            gap: 20px;
            align-items: center;
            box-shadow: 0 10px 25px rgba(0, 0, 0, .06);
        }

        .audio-alert {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.85);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        /* ===============================
   🔊 AUDIO OVERLAY
   =============================== */
        .audio-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.75);
            /* fond sombre */
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        /* Carte centrale */
        .audio-modal {
            background: #ffffff;
            padding: 30px 35px;
            border-radius: 16px;
            width: 100%;
            max-width: 420px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
            animation: pop 0.25s ease-out;
        }

        .audio-modal h3 {
            margin-bottom: 10px;
            font-size: 22px;
            color: #1e293b;
        }

        .audio-modal p {
            font-size: 15px;
            color: #475569;
            margin-bottom: 20px;
        }

        /* Bouton */
        .btn-primary {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 12px 22px;
            border-radius: 10px;
            font-size: 16px;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        /* Masquage après activation */
        .audio-overlay.hidden {
            display: none;
        }

        /* Animation légère */
        @keyframes pop {
            from {
                transform: scale(0.9);
                opacity: 0;
            }

            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        /* ===============================
   📣 CARD APPEL CLIENT
   =============================== */

        .call-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 55vh;
            /* prend la place principale */
        }

        .call-card {
            background: #ffffff;
            border-radius: 24px;
            padding: 60px 80px;
            text-align: center;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.08);
            min-width: 60%;
        }

        /* Ligne agent */
        .agent-line {
            font-size: 36px;
            font-weight: 700;
            color: #1e40af;
            margin-bottom: 18px;
        }

        /* Ligne client (plus visible) */
        .client-line {
            font-size: 64px;
            font-weight: 800;
            color: #020617;
        }

        /* Responsive TV / écran réduit */
        @media (max-width: 900px) {
            .call-card {
                padding: 40px;
                min-width: 90%;
            }

            .client-line {
                font-size: 48px;
            }
        }
    </style>
</head>

<body>

    <div id="audio-overlay" class="audio-overlay">
        <div class="audio-modal">
            <h3>🔊 Activer le son</h3>
            <p>
                Pour entendre l’annonce vocale et la sonnerie,
                veuillez activer le son.
            </p>
            <button id="enable-sound" class="btn-primary">
                ▶️ Activer le son
            </button>
        </div>
    </div>

    <div class="screen">

        <!-- ===== ZONE CENTRALE PERMANENTE ===== -->
        <div class="call-wrapper">
            <div class="call-card">
                <div id="agent-line" class="client-line">
                    Agent —
                </div>

                <div id="client-line" class="client-line">
                    Client —
                </div>
            </div>
        </div>


        <!-- ===== FOOTER QR ===== -->
        <div class="footer">
            <div class="info-card">
                <div id="qr-wifi"></div>
                <div class="info-text">
                    <h4>Code QR pour se connecter au réseau WI-FI</h4>
                    <p>Étape 1 : Connexion à internet</p>
                </div>
            </div>

            <div class="info-card">
                <div id="qr-ticket"></div>
                <div class="info-text">
                    <h4>Code QR pour prendre un ticket</h4>
                    <p>Étape 2 : Choix du ticket</p>
                </div>
            </div>
        </div>

    </div>

    {{-- Sonnerie --}}
    <audio id="ding" src="/ding.mp3" preload="auto"></audio>

    {{-- JS --}}

    @vite('resources/js/display.js')


    <script>
        document.addEventListener('DOMContentLoaded', () => {

            /* ===============================
               1️⃣ QR CODE WIFI
               =============================== */

            // ⚠️ À CONFIGURER
            const WIFI_SSID = "DTLBOX23";
            const WIFI_PASSWORD = "P@sser=123";
            const WIFI_TYPE = "WPA"; // WPA | WEP | nopass

            // Format standard WiFi QR
            const wifiPayload =
                `WIFI:T:${WIFI_TYPE};S:${WIFI_SSID};P:${WIFI_PASSWORD};;`;

            new QRCode(document.getElementById("qr-wifi"), {
                text: wifiPayload,
                width: 130,
                height: 130,
                correctLevel: QRCode.CorrectLevel.H
            });


            /* ===============================
               2️⃣ QR CODE PRISE DE TICKET
               =============================== */

            const ticketUrl = "{{ route('ticket.create') }}";

            new QRCode(document.getElementById("qr-ticket"), {
                text: ticketUrl,
                width: 130,
                height: 130,
                correctLevel: QRCode.CorrectLevel.H
            });

        });
    </script>



</body>

</html>
