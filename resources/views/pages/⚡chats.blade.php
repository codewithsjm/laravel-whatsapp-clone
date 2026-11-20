<?php

use App\Models\Conversation;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Chats')] class extends Component
{
    public ?Conversation $conversation = null;
};
?>

<div class="flex h-[calc(100svh-7.5rem)] overflow-hidden rounded-xl border border-zinc-200 lg:h-[calc(100svh-4rem)] dark:border-zinc-700">
    <livewire:chat-list :active="$conversation?->id" />

    <div class="hidden flex-1 flex-col items-center justify-center gap-2 bg-zinc-50 md:flex dark:bg-zinc-900">
        <flux:icon.chat-bubble-oval-left-ellipsis class="size-12 text-zinc-300 dark:text-zinc-600" />
        <flux:text>{{ __('Pick a chat to start messaging.') }}</flux:text>
    </div>
</div>
