<div class="flex h-full flex-col">
    <div class="p-3">
        <button type="button" wire:click="newChat"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-its-accent px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-its-blue">
            <i class="fa-solid fa-plus"></i> Obrolan Baru
        </button>
    </div>

    <p class="px-4 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Riwayat obrolan</p>

    <nav class="flex-1 space-y-1 overflow-y-auto px-2 pb-4">
        @forelse ($this->conversations as $conversation)
            <div wire:key="conv-{{ $conversation->id }}"
                 @class([
                     'group flex items-center gap-1 rounded-lg pr-1 transition',
                     'bg-its-light text-its-blue' => $conversation->id === $activeId,
                     'text-slate-600 hover:bg-slate-100' => $conversation->id !== $activeId,
                 ])>
                <button type="button" wire:click="select({{ $conversation->id }})"
                        class="min-w-0 flex-1 px-3 py-2 text-left">
                    <span class="block truncate text-sm font-medium">{{ $conversation->title }}</span>
                    <span class="text-[11px] text-slate-400">
                        {{ $conversation->messages_count }} pesan · {{ $conversation->updated_at->locale('id')->diffForHumans() }}
                    </span>
                </button>
                <button type="button" wire:click="delete({{ $conversation->id }})"
                        wire:confirm="Hapus obrolan ini beserta seluruh pesannya?"
                        class="rounded-md p-1.5 text-slate-400 opacity-0 hover:bg-red-50 hover:text-red-600 focus:opacity-100 group-hover:opacity-100"
                        aria-label="Hapus obrolan">
                    <i class="fa-regular fa-trash-can text-xs"></i>
                </button>
            </div>
        @empty
            <p class="px-3 py-6 text-center text-sm text-slate-400">Belum ada obrolan.<br>Mulai dengan mengirim prompt.</p>
        @endforelse
    </nav>
</div>
