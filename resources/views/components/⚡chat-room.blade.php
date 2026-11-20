<?php

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Conversation $conversation;

    #[Validate('nullable|required_without:photo|string|max:2000')]
    public string $body = '';

    #[Validate('nullable|image|max:5120')]
    public ?TemporaryUploadedFile $photo = null;

    public function mount(): void
    {
        $this->conversation->markAsRead(auth()->user());
    }

    /** @return Collection<int, Message> */
    #[Computed]
    public function messages(): Collection
    {
        $this->conversation->load('users'); // fresh receipts for the ticks

        return $this->conversation->messages()->with('user')->oldest()->get();
    }

    #[On('echo-private:conversation.{conversation.id},MessageSent')]
    public function messageReceived(): void
    {
        // Rendering again shows the new message; the list moves the chat to the top.
        $this->conversation->markAsRead(auth()->user());
        $this->dispatch('chat-updated');
    }

    #[On('echo-private:conversation.{conversation.id},ReceiptsUpdated')]
    public function receiptsUpdated(): void
    {
        // Rendering again turns the ticks grey or blue.
    }

    public function send(): void
    {
        $this->validate();

        $message = $this->conversation->messages()->create([
            'user_id' => auth()->id(),
            'body' => $this->body ?: null,
            // The "local" disk is private (storage/app/private): no public URL, ever.
            'photo_path' => $this->photo?->store('photos'),
        ]);

        broadcast(new MessageSent($message))->toOthers();

        $this->reset('body', 'photo');
        $this->dispatch('chat-updated');
    }
};
?>

<div class="flex min-w-0 flex-1 flex-col" x-data="typing({{ $conversation->id }}, @js(Str::before(auth()->user()->name, ' ')))" x-init="$watch('$store.online.ids', () => $wire.$refresh())">
    @php($title = $conversation->titleFor(auth()->user()))
    @php($other = $conversation->is_group ? null : $conversation->otherMember(auth()->user()))
    <header class="flex items-center gap-3 border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
        <a href="{{ route('chats') }}" wire:navigate class="md:hidden">
            <flux:icon.arrow-left class="size-5" />
        </a>
        <flux:avatar :name="$title" color="auto" circle />
        <div class="min-w-0">
            <flux:heading size="lg">{{ $title }}</flux:heading>
            @if ($conversation->is_group)
                <p x-show="typing" x-cloak class="text-sm text-emerald-600 dark:text-emerald-400">
                    <span x-text="typing"></span> {{ __('is typing…') }}
                </p>
                <p x-show="! typing" class="truncate text-sm text-zinc-500 dark:text-zinc-400">
                    {{ $conversation->users->map(fn ($user) => Str::before($user->name, ' '))->join(', ') }}
                </p>
            @else
                <p x-show="typing" x-cloak class="text-sm text-emerald-600 dark:text-emerald-400">{{ __('typing…') }}</p>
                <p x-show="! typing && $store.online.has({{ $other?->id ?? 0 }})" x-cloak class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('online') }}</p>
                <p x-show="! typing && ! $store.online.has({{ $other?->id ?? 0 }})" class="text-sm text-zinc-500 dark:text-zinc-400">{{ $other?->lastSeen() }}</p>
            @endif
        </div>
    </header>

    <div
        class="flex-1 space-y-2 overflow-y-auto bg-[#efeae2] p-4 dark:bg-zinc-900"
        x-data="{ down() { $el.scrollTop = $el.scrollHeight } }"
        x-init="down(); new MutationObserver(() => down()).observe($el, { childList: true, subtree: true })"
    >
        @foreach ($this->messages as $message)
            @php($mine = $message->user_id === auth()->id())
            <div wire:key="message-{{ $message->id }}" @class(['flex', 'justify-end' => $mine])>
                <div @class([
                    'max-w-[75%] rounded-xl px-3 py-1.5 shadow-sm',
                    'rounded-tr-none bg-[#d9fdd3] dark:bg-emerald-900' => $mine,
                    'rounded-tl-none bg-white dark:bg-zinc-800' => ! $mine,
                ])>
                    @if ($conversation->is_group && ! $mine)
                        <p @class([
                            'text-xs font-semibold',
                            ['text-rose-600', 'text-sky-600', 'text-amber-600', 'text-violet-600', 'text-teal-600'][$message->user_id % 5],
                        ])>{{ $message->user->name }}</p>
                    @endif
                    @if ($message->photo_path)
                        <img src="{{ route('messages.photo', $message) }}" alt="" class="-mx-1.5 mt-0.5 mb-1 max-h-72 rounded-lg" />
                    @endif
                    @if ($message->body)
                        <p class="break-words whitespace-pre-line">{{ $message->body }}</p>
                    @endif
                    <p class="flex items-center justify-end gap-1 text-[11px] text-zinc-500 dark:text-zinc-400">
                        {{ $message->created_at->format('H:i') }}
                        @if ($mine)
                            @php($status = $conversation->statusOf($message))
                            @if ($status === 'sent')
                                <flux:icon.check variant="micro" :aria-label="__('Sent')" />
                            @else
                                <flux:icon.check-check
                                    variant="micro"
                                    :aria-label="$status === 'read' ? __('Read') : __('Delivered')"
                                    @class(['text-sky-500' => $status === 'read'])
                                />
                            @endif
                        @endif
                    </p>
                </div>
            </div>
        @endforeach
    </div>

    @if ($photo && ! $errors->has('photo'))
        <div class="flex items-center gap-3 border-t border-zinc-200 px-3 pt-3 dark:border-zinc-700">
            <img src="{{ $photo->temporaryUrl() }}" alt="" class="h-20 rounded-lg object-cover" />
            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="$set('photo', null)" :aria-label="__('Remove photo')" />
        </div>
    @endif

    @error('photo')
        <p class="border-t border-zinc-200 px-3 pt-2 text-sm text-red-600 dark:border-zinc-700">{{ $message }}</p>
    @enderror

    <form wire:submit="send" class="flex items-center gap-2 border-t border-zinc-200 p-3 dark:border-zinc-700">
        <label class="cursor-pointer text-zinc-500 hover:text-zinc-800 dark:hover:text-white" aria-label="{{ __('Attach a photo') }}">
            <flux:icon.paper-clip class="size-6" />
            <input type="file" wire:model="photo" accept="image/*" class="hidden" />
        </label>
        <flux:input wire:model="body" x-on:keydown="whisper()" :placeholder="$photo ? __('Add a caption') : __('Type a message')" autocomplete="off" class="flex-1" />
        <flux:button type="submit" variant="primary" icon="paper-airplane" :aria-label="__('Send')" />
    </form>
</div>
