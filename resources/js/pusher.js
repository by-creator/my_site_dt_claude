import Pusher from "pusher-js";

window.PusherInstance = function () {
    if (window._pusher) return window._pusher;

    window._pusher = new Pusher(
        document.querySelector('meta[name="pusher-key"]').content,
        {
            cluster: document.querySelector('meta[name="pusher-cluster"]').content,
            forceTLS: true,
        }
    );

    return window._pusher;
};
