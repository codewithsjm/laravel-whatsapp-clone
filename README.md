# Gumzo — build a WhatsApp clone in Laravel

Source code for the **Code with SJM** course *How to Build a WhatsApp Clone in Laravel 13 (Livewire + Reverb, Full
Course)* on [youtube.com/@codewithsjm](https://www.youtube.com/@codewithsjm).

Gumzo ("chat" in Swahili) is a WhatsApp-style real-time chat app: a list of your chats, message bubbles, messages that
arrive instantly over WebSockets, "typing…", who's online and "last seen", read ticks (sent, delivered, read), photos
kept private, group chats, unread counts and a notification with a sound.

**Stack:** Laravel 13 · Livewire 4 (single-file components) · Flux UI · [Laravel Reverb](https://reverb.laravel.com) ·
Laravel Echo · Alpine.js · Tailwind CSS 4 · SQLite · Pest

## Follow along part by part

Every step in the video is one commit (`wa05.2 …`), and every part ends at a tag. Check out a tag to see the code
exactly as it is at the end of that part:

| Tag | Part |
|---|---|
| `wa00` | A fresh Laravel Livewire starter kit |
| `wa01` | A fresh Livewire app |
| `wa02` | Conversations and messages |
| `wa03` | The chats screen |
| `wa04` | The chat room |
| `wa05` | Real time with Reverb |
| `wa06` | typing… (whispers) |
| `wa07` | Who's online (presence) |
| `wa08` | Read ticks |
| `wa09` | Sending photos |
| `wa10` | Group chats |
| `wa11` | Unread counts and notifications |

```bash
git checkout wa05   # the code at the end of part 5
git checkout main   # back to the finished app
```

## Run it

You need PHP 8.4, Composer and Node.js.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Reverb needs an app id, key and secret in `.env`: fill in `REVERB_APP_ID`, `REVERB_APP_KEY` and `REVERB_APP_SECRET`
with any random values (for example `123456`, and two random strings of letters and digits). Never commit them.
Then create the database and start everything (the Laravel server, a queue worker, Vite and Reverb):

```bash
php artisan migrate --seed
composer run dev
```

Open http://127.0.0.1:8000 in two different browsers (or one normal and one private window) and sign in as two people:

| Email | Password |
|---|---|
| `zawadi@gumzo.test` | `password` |
| `amani@gumzo.test` | `password` |

Run the tests with `php artisan test`.

## License

MIT — see [LICENSE](LICENSE).
