// Everyone who is signed in joins the "online" presence channel. Reverb tells us who is here when we join,
// and who joins or leaves after that. Alpine keeps the ids in a store any page can read.
document.addEventListener("alpine:init", () => {
    window.Alpine.store("online", {
        ids: [],
        has(id) {
            return this.ids.includes(id);
        },
    });

    if (!document.querySelector('meta[name="user-id"]')) return;

    window.Echo.join("online")
        .here((users) => (window.Alpine.store("online").ids = users.map((user) => user.id)))
        .joining((user) => window.Alpine.store("online").ids.push(user.id))
        .leaving((user) => {
            const store = window.Alpine.store("online");
            store.ids = store.ids.filter((id) => id !== user.id);
        });
});
