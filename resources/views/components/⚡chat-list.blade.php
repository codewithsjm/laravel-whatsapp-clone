<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public ?int $active = null;

    public string $search = '';

    public string $groupName = '';

    /** @var list<int> */
    public array $members = [];

    #[Locked]
    public int $userId;

    public function mount(): void
    {
        $this->userId = auth()->id();

        // Opening Gumzo delivers everything that was waiting for you.
        foreach ($this->conversations as $conversation) {
            $conversation->markAsDelivered(auth()->user());
        }
    }

    /**
     * @param  array{id: int, conversation_id: int}  $event
     */
    #[On('echo-private:App.Models.User.{userId},MessageSent')]
    public function messageArrived(array $event): void
    {
        $conversation = auth()->user()->conversations()->find($event['conversation_id']);
        $conversation?->markAsDelivered(auth()->user());

        // A message in another chat: show a toast (the open chat already shows the message itself).
        if ($conversation && $conversation->id !== $this->active) {
            $this->dispatch('new-message',
                title: $conversation->titleFor(auth()->user()),
                body: $conversation->latestMessage->preview(),
                url: route('chats', $conversation),
            );
        }
    }

    /** @return Collection<int, Conversation> */
    #[Computed]
    public function conversations(): Collection
    {
        return auth()->user()->conversations()
            ->with(['users', 'latestMessage'])
            // Messages from the others since I last read this chat (the pivot is already joined).
            ->withCount(['messages as unread_count' => fn ($query) => $query
                ->where('messages.user_id', '!=', auth()->id())
                ->where(fn ($query) => $query
                    ->whereNull('conversation_user.last_read_at')
                    ->orWhereColumn('messages.created_at', '>', 'conversation_user.last_read_at'))])
            ->get();
    }

    /** @return Collection<int, User> */
    #[Computed]
    public function contacts(): Collection
    {
        return User::query()
            ->whereKeyNot(auth()->id())
            ->when($this->search, fn ($query) => $query->whereLike('name', "%{$this->search}%"))
            ->orderBy('name')
            ->get();
    }

    #[On('chat-updated')]
    public function refreshList(): void
    {
        // Rendering again picks up the newest last messages and order.
    }

    public function createGroup(): void
    {
        $this->validate([
            'groupName' => 'required|string|max:60',
            'members' => 'required|array|min:1',
            'members.*' => 'integer|exists:users,id',
        ]);

        $group = Conversation::create(['name' => $this->groupName, 'is_group' => true]);
        $group->users()->attach([auth()->id(), ...$this->members]);

        $this->redirectRoute('chats', $group, navigate: true);
    }

    public function startChat(int $userId): void
    {
        $conversation = Conversation::between(auth()->user(), User::findOrFail($userId));

        $this->redirectRoute('chats', $conversation, navigate: true);
    }
};
?>

<div @class(['w-full flex-col border-zinc-200 md:flex md:w-80 md:border-e dark:border-zinc-700', 'hidden' => $active, 'flex' => ! $active])>
    <div class="flex items-center justify-between px-4 py-3">
        <flux:heading size="lg">{{ __('Chats') }}</flux:heading>

        <div class="flex">
            <flux:modal.trigger name="new-group">
                <flux:button size="sm" variant="ghost" icon="user-group" :tooltip="__('New group')" />
            </flux:modal.trigger>
            <flux:modal.trigger name="new-chat">
                <flux:button size="sm" variant="ghost" icon="pencil-square" :tooltip="__('New chat')" />
            </flux:modal.trigger>
        </div>
    </div>

    <flux:modal name="new-chat" class="w-full max-w-sm">
        <div class="space-y-4">
            <flux:heading size="lg">{{ __('New chat') }}</flux:heading>

            <flux:input wire:model.live="search" icon="magnifying-glass" :placeholder="__('Search people')" />

            <div class="max-h-80 space-y-1 overflow-y-auto">
                @foreach ($this->contacts as $contact)
                    <button
                        type="button"
                        wire:click="startChat({{ $contact->id }})"
                        wire:key="contact-{{ $contact->id }}"
                        class="flex w-full items-center gap-3 rounded-lg px-2 py-2 text-start hover:bg-zinc-100 dark:hover:bg-zinc-700/50"
                    >
                        <flux:avatar :name="$contact->name" color="auto" circle size="sm" />
                        <span>{{ $contact->name }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </flux:modal>

    <flux:modal name="new-group" class="w-full max-w-sm">
        <form wire:submit="createGroup" class="space-y-4">
            <flux:heading size="lg">{{ __('New group') }}</flux:heading>

            <flux:input wire:model="groupName" :label="__('Group name')" :placeholder="__('Safari ya Zanzibar')" />

            <flux:checkbox.group wire:model="members" :label="__('Members')" class="max-h-64 overflow-y-auto">
                @foreach ($this->contacts as $contact)
                    <flux:checkbox :value="$contact->id" :label="$contact->name" wire:key="member-{{ $contact->id }}" />
                @endforeach
            </flux:checkbox.group>

            <flux:button type="submit" variant="primary" class="w-full">{{ __('Create group') }}</flux:button>
        </form>
    </flux:modal>

    <div class="flex-1 overflow-y-auto">
        @forelse ($this->conversations as $conversation)
            @php($title = $conversation->titleFor(auth()->user()))
            @php($other = $conversation->is_group ? null : $conversation->otherMember(auth()->user()))
            @php($unread = $conversation->id === $active ? 0 : $conversation->unread_count)
            <a
                href="{{ route('chats', $conversation) }}"
                wire:navigate
                wire:key="chat-{{ $conversation->id }}"
                @class([
                    'flex items-center gap-3 px-4 py-3 hover:bg-zinc-100 dark:hover:bg-zinc-700/50',
                    'bg-zinc-100 dark:bg-zinc-700/50' => $conversation->id === $active,
                ])
            >
                <div class="relative">
                    <flux:avatar :name="$title" color="auto" circle />
                    <span
                        x-show="$store.online.has({{ $other?->id ?? 0 }})"
                        x-cloak
                        class="absolute end-0 bottom-0 size-3 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-zinc-900"
                    ></span>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="truncate font-medium">{{ $title }}</span>
                        <span @class(['shrink-0 text-xs', 'font-semibold text-emerald-600' => $unread, 'text-zinc-500' => ! $unread])>
                            {{ $conversation->latestMessage?->shortTime() }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <p class="truncate text-sm text-zinc-500 dark:text-zinc-400">{{ $conversation->latestMessage?->preview() }}</p>
                        @if ($unread)
                            <span class="min-w-5 shrink-0 rounded-full bg-emerald-500 px-1.5 text-center text-xs font-semibold leading-5 text-white">
                                {{ $unread }}
                            </span>
                        @endif
                    </div>
                </div>
            </a>
        @empty
            <flux:text class="px-4 py-8 text-center">{{ __('No chats yet.') }}</flux:text>
        @endforelse
    </div>

    <div
        x-data="{ toast: null, timer: null }"
        x-on:new-message.window="
            toast = $event.detail;
            new Audio('/sounds/pop.mp3').play().catch(() => {});
            clearTimeout(timer);
            timer = setTimeout(() => (toast = null), 4000);
        "
        x-show="toast"
        x-cloak
        x-transition
        class="fixed end-4 top-4 z-50"
    >
        <button
            type="button"
            x-on:click="Livewire.navigate(toast.url)"
            class="flex w-72 items-center gap-3 rounded-xl bg-white p-3 text-start shadow-lg ring-1 ring-zinc-200 dark:bg-zinc-800 dark:ring-zinc-700"
        >
            <flux:icon.chat-bubble-oval-left-ellipsis class="size-7 shrink-0 text-emerald-600" />
            <span class="min-w-0">
                <span class="block truncate font-medium" x-text="toast?.title"></span>
                <span class="block truncate text-sm text-zinc-500 dark:text-zinc-400" x-text="toast?.body"></span>
            </span>
        </button>
    </div>
</div>
