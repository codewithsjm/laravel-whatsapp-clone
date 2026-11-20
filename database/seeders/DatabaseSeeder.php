<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Everyone signs in with the password "password".
        $people = [
            'Zawadi Kimaro' => 'zawadi@gumzo.test',
            'Amani Mwakyusa' => 'amani@gumzo.test',
            'Baraka Massawe' => 'baraka@gumzo.test',
            'Rehema Said' => 'rehema@gumzo.test',
            'Juma Hamisi' => 'juma@gumzo.test',
            'Upendo Lyimo' => 'upendo@gumzo.test',
            'Daudi Mrema' => 'daudi@gumzo.test',
        ];

        $user = [];
        foreach ($people as $name => $email) {
            $user[strtok($name, ' ')] = User::factory()->create(['name' => $name, 'email' => $email]);
        }

        ['Zawadi' => $zawadi, 'Amani' => $amani, 'Baraka' => $baraka, 'Rehema' => $rehema,
            'Upendo' => $upendo, 'Daudi' => $daudi] = $user;

        $this->chat(now()->subDays(2)->setTime(18, 20), [
            [$upendo, 'Zawadi, did you get home safe from Arusha?'],
            [$zawadi, 'Yes! The bus was on time for once 😄'],
            [$upendo, 'Haha, a miracle. Lala salama!'],
        ]);

        $this->chat(now()->subDay()->setTime(9, 5), [
            [$rehema, 'Habari ya asubuhi! Is the design ready for the client?'],
            [$zawadi, 'Almost. I will send it before lunch.'],
            [$rehema, 'Asante sana 🙏'],
        ]);

        $this->chat(now()->subHours(5), [
            [$amani, 'Mambo Zawadi! Are you coming to the meetup in Mbeya next week?'],
            [$zawadi, 'Poa! Yes, I already booked the bus.'],
            [$amani, 'Great, I will save you a seat 👍'],
        ]);

        $this->chat(now()->subHours(2), [
            [$baraka, 'Habari Zawadi! Are we still meeting at the office tomorrow?'],
            [$zawadi, 'Nzuri sana! Yes, at 9. I will bring the laptop.'],
            [$baraka, 'Perfect. Don\'t forget the charger this time 😂'],
            [$baraka, 'And the projector cable, please 🙏'],
        ], read: false);

        $safari = Conversation::create(['name' => 'Safari ya Zanzibar', 'is_group' => true]);
        $safari->users()->attach([$zawadi->id, $amani->id, $baraka->id, $rehema->id]);
        $this->chat(now()->subHours(4), [
            [$rehema, 'Karibuni! Let\'s plan the Zanzibar trip here 🏝️'],
            [$baraka, 'Ferry from Dar on Friday morning?'],
            [$amani, 'Works for me. I\'ll book Stone Town for two nights.'],
            [$zawadi, 'Count me in! I\'ll bring snacks 😄'],
        ], in: $safari);

        $this->chat(now()->subHours(3), [
            [$amani, 'Daudi, the match starts at 4. Simba or Yanga?'],
            [$daudi, 'Simba, always! See you there.'],
        ]);
    }

    /**
     * A chat between two people, one message every few minutes from $start. Everything is delivered;
     * when $read is false, each person has only read up to their own last message.
     *
     * @param  list<array{User, string}>  $lines
     */
    private function chat(CarbonInterface $start, array $lines, bool $read = true, ?Conversation $in = null): void
    {
        $people = collect($lines)->map(fn ($line) => $line[0])->unique('id');
        $conversation = $in ?? Conversation::between($people->first(), $people->last());

        foreach ($lines as $i => [$from, $body]) {
            $at = $start->copy()->addMinutes($i * 3);
            $conversation->messages()->create(['user_id' => $from->id, 'body' => $body])
                ->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
            $conversation->forceFill(['updated_at' => $at])->saveQuietly();
        }

        foreach ($people as $person) {
            $ownLast = collect($lines)->keys()->filter(fn ($i) => $lines[$i][0]->is($person))->last();
            $conversation->users()->updateExistingPivot($person->id, [
                'last_delivered_at' => $at,
                'last_read_at' => $read ? $at : $start->copy()->addMinutes($ownLast * 3),
            ]);
        }
    }
}
