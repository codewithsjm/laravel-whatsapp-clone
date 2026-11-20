// "typing…" uses whispers: tiny events that go from one browser to the others through Reverb, without
// touching Laravel or the database. Reverb lets members of a private channel whisper by default.
document.addEventListener("alpine:init", () => {
    window.Alpine.data("typing", (conversationId, name) => ({
        typing: null,
        lastSent: 0,
        timer: null,

        init() {
            this.channel = window.Echo.private(`conversation.${conversationId}`)
                .listenForWhisper("typing", (event) => this.show(event.name))
                .listen("MessageSent", () => (this.typing = null));
        },

        // Someone is typing: show it for three seconds, unless they keep going.
        show(who) {
            this.typing = who;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => (this.typing = null), 3000);
        },

        // Called on every key press, but whispers at most once a second.
        whisper() {
            if (Date.now() - this.lastSent < 1000) return;
            this.lastSent = Date.now();
            this.channel.whisper("typing", { name });
        },
    }));
});
