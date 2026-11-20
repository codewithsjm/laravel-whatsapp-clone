<?php

use App\Models\Conversation;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public ?int $active = null;

    /** @return Collection<int, Conversation> */
    #[Computed]
    public function conversations(): Collection
    {
        return auth()->user()->conversations()->with(['users', 'latestMessage'])->get();
    }
};
?>

<div @class(['w-full flex-col border-zinc-200 md:flex md:w-80 md:border-e dark:border-zinc-700', 'hidden' => $active, 'flex' => ! $active])>
    <div class="flex items-center justify-between px-4 py-3">
        <flux:heading size="lg">{{ __('Chats') }}</flux:heading>
    </div>

    <div class="flex-1 overflow-y-auto">
        @forelse ($this->conversations as $conversation)
            @php($title = $conversation->titleFor(auth()->user()))
            <a
                href="{{ route('chats', $conversation) }}"
                wire:navigate
                wire:key="chat-{{ $conversation->id }}"
                @class([
                    'flex items-center gap-3 px-4 py-3 hover:bg-zinc-100 dark:hover:bg-zinc-700/50',
                    'bg-zinc-100 dark:bg-zinc-700/50' => $conversation->id === $active,
                ])
            >
                <flux:avatar :name="$title" color="auto" circle />

                <div class="min-w-0 flex-1">
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="truncate font-medium">{{ $title }}</span>
                        <span class="shrink-0 text-xs text-zinc-500">{{ $conversation->latestMessage?->shortTime() }}</span>
                    </div>
                    <p class="truncate text-sm text-zinc-500 dark:text-zinc-400">{{ $conversation->latestMessage?->body }}</p>
                </div>
            </a>
        @empty
            <flux:text class="px-4 py-8 text-center">{{ __('No chats yet.') }}</flux:text>
        @endforelse
    </div>
</div>
