<div class="border-t border-slate-200 p-3">
    {{-- Challenge 3: poll the server every second, only while the background scan is active --}}
    @if ($scan?->isActive())
        <span wire:poll.1s class="hidden"></span>
    @endif

    <p class="mb-2 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
        <i class="fa-solid fa-magnifying-glass-chart"></i> Scan file kode
    </p>

    <form wire:submit="start" class="flex items-center gap-2">
        <label class="min-w-0 flex-1 cursor-pointer truncate rounded-lg border border-dashed border-slate-300 px-3 py-2 text-xs text-slate-500 hover:border-its-accent hover:text-its-accent">
            <input type="file" wire:model="upload" class="hidden">
            <span wire:loading.remove wire:target="upload">
                {{ $upload ? $upload->getClientOriginalName() : 'Pilih file (.php, .js, …)' }}
            </span>
            <span wire:loading wire:target="upload"><i class="fa-solid fa-circle-notch fa-spin"></i> Mengunggah…</span>
        </label>
        <button type="submit" wire:loading.attr="disabled" wire:target="upload,start"
                @disabled($scan?->isActive())
                class="rounded-lg bg-slate-800 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-900 disabled:cursor-not-allowed disabled:bg-slate-400">
            Scan
        </button>
    </form>
    @error('upload')
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror

    @if ($scan)
        @php
            $barColor = match ($scan->status) {
                'done' => 'bg-emerald-500',
                'failed' => 'bg-red-500',
                default => 'bg-its-accent',
            };
            $statusLabel = match ($scan->status) {
                'queued' => 'Menunggu queue worker…',
                'running' => 'Memindai…',
                'done' => $scan->findings.' temuan',
                default => 'Gagal',
            };
        @endphp
        <div class="mt-3">
            <div class="mb-1 flex items-center justify-between gap-2 text-xs">
                <span class="truncate font-medium text-slate-700">{{ $scan->filename }}</span>
                <span class="shrink-0 text-slate-500">{{ $scan->progress }}%</span>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-slate-200">
                <div class="h-full rounded-full transition-all duration-700 {{ $barColor }} {{ $scan->isActive() ? 'animate-pulse' : '' }}"
                     style="width: {{ $scan->progress }}%"></div>
            </div>
            <p class="mt-1 text-[11px] text-slate-500">
                @if ($scan->isActive())
                    <i class="fa-solid fa-circle-notch fa-spin"></i>
                @endif
                {{ $statusLabel }}
            </p>

            <div class="mt-2 max-h-32 overflow-y-auto rounded-lg bg-slate-900 p-2 font-mono text-[11px] leading-relaxed text-slate-300"
                 x-data x-init="new MutationObserver(() => $el.scrollTop = $el.scrollHeight).observe($el, { childList: true, subtree: true })">
                @foreach ($scan->logs ?? [] as $log)
                    <div wire:key="log-{{ $scan->id }}-{{ $loop->index }}">› {{ $log }}</div>
                @endforeach
            </div>

            @if ($scan->status === 'done' && $scan->findings > 0)
                <button type="button" wire:click="askAi"
                        class="mt-2 w-full rounded-lg border border-its-accent px-3 py-1.5 text-xs font-semibold text-its-accent hover:bg-its-light">
                    <i class="fa-solid fa-robot"></i> Tanya AI soal temuan ini
                </button>
            @endif
        </div>
    @endif
</div>
