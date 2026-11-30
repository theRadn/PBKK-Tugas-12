<div class="flex h-full flex-col">
    {{-- Messages --}}
    <div class="flex-1 overflow-y-auto" x-data x-init="hub.autoScroll($el)">
        <div class="mx-auto max-w-3xl space-y-5 px-4 py-6">
            @if ($messages->isEmpty() && ! $pendingPrompt)
                <div class="flex flex-col items-center pt-10 text-center sm:pt-20">
                    <span class="mb-4 grid h-14 w-14 place-items-center rounded-2xl bg-its-light text-its-accent">
                        <i class="fa-solid fa-wand-magic-sparkles text-2xl"></i>
                    </span>
                    <h1 class="text-2xl font-bold text-slate-900">Apa yang ingin kamu bangun?</h1>
                    <p class="mt-1 text-sm text-slate-500">Tanya ide proyek, arsitektur Laravel, atau minta contoh kode.</p>
                    <div class="mt-6 grid w-full gap-2 sm:grid-cols-3">
                        @foreach ($suggestions as $i => $suggestion)
                            <button type="button" wire:click="useSuggestion({{ $i }})" wire:loading.attr="disabled"
                                    class="rounded-xl border border-slate-200 bg-white p-3 text-left text-sm text-slate-600 shadow-sm hover:border-its-accent hover:text-its-accent disabled:opacity-50">
                                {{ $suggestion }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            @foreach ($messages as $message)
                @if ($message->isUser())
                    <div wire:key="msg-{{ $message->id }}" class="flex justify-end">
                        <div class="max-w-[85%] whitespace-pre-wrap break-words rounded-2xl rounded-br-md bg-its-accent px-4 py-2.5 text-[15px] text-white shadow-sm">{{ $message->content }}</div>
                    </div>
                @else
                    @php($codeCount = count($message->codeBlocks()))
                    <div wire:key="msg-{{ $message->id }}" class="flex gap-3">
                        <span class="mt-1 grid h-8 w-8 shrink-0 place-items-center rounded-full bg-slate-800 text-xs text-white">
                            <i class="fa-solid fa-robot"></i>
                        </span>
                        <div class="min-w-0 max-w-[85%]">
                            {{-- wire:ignore keeps client-side syntax highlighting after re-renders --}}
                            <div wire:ignore x-data x-init="hub.highlight($el)"
                                 class="md rounded-2xl rounded-tl-md border border-slate-200 bg-white px-4 py-3 text-[15px] text-slate-800 shadow-sm">
                                {!! $message->html() !!}
                            </div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 px-1 text-[11px] text-slate-400">
                                <span><i class="fa-solid fa-microchip"></i> {{ $message->model }}</span>
                                @if ($message->tokens)
                                    <span>{{ $message->tokens }} token</span>
                                @endif
                                @if ($message->fallback_used)
                                    <span class="text-amber-600">fallback → {{ $message->provider }}</span>
                                @endif
                                @if ($codeCount > 0)
                                    <button type="button" class="font-medium text-its-accent hover:underline"
                                            x-on:click="code = true"
                                            wire:click="$dispatch('show-code', { messageId: {{ $message->id }} })">
                                        <i class="fa-solid fa-code"></i> Lihat {{ $codeCount }} blok kode
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach

            {{-- Streaming answer (Challenge 1): tokens are appended live by wire:stream --}}
            @if ($pendingPrompt)
                <div wire:key="pending" class="flex gap-3">
                    <span class="mt-1 grid h-8 w-8 shrink-0 place-items-center rounded-full bg-slate-800 text-xs text-white">
                        <i class="fa-solid fa-robot"></i>
                    </span>
                    <div class="min-w-0 max-w-[85%] rounded-2xl rounded-tl-md border border-slate-200 bg-white px-4 py-3 text-[15px] shadow-sm">
                        <div class="typing-dots"><span></span><span></span><span></span></div>
                        <div wire:stream="answer" class="stream-text whitespace-pre-wrap break-words"></div>
                    </div>
                </div>
            @endif

            @if ($unanswered)
                <div class="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span class="flex-1">{{ $error ?? 'Prompt terakhir belum mendapat jawaban AI.' }}</span>
                    <button type="button" wire:click="retry" wire:loading.attr="disabled"
                            class="rounded-lg bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-50">
                        Coba lagi
                    </button>
                </div>
            @endif
        </div>
    </div>

    {{-- Prompt box --}}
    <div class="border-t border-slate-200 bg-white px-4 py-3">
        <form wire:submit="send" class="mx-auto max-w-3xl">
            <div class="flex items-end gap-2 rounded-2xl border border-slate-300 bg-white p-2 focus-within:border-its-accent focus-within:ring-2 focus-within:ring-its-accent/20">
                <textarea wire:model="prompt" rows="1" maxlength="2000"
                          placeholder="Tulis prompt…"
                          title="Enter untuk kirim, Shift+Enter untuk baris baru"
                          class="max-h-40 min-h-[2.5rem] flex-1 resize-none border-0 bg-transparent px-2 py-2 text-[15px] outline-none"
                          x-data x-init="hub.autoGrow($el)"
                          x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $refs.send.click() }"
                          wire:loading.attr="readonly" wire:target="send,generate,retry,useSuggestion"></textarea>

                {{-- Loading guard: disabled by wire:loading AND by server state while the AI is thinking --}}
                <button type="submit" x-ref="send"
                        wire:loading.attr="disabled" wire:target="send,generate,retry,useSuggestion"
                        @disabled($pendingPrompt !== null)
                        class="flex h-10 shrink-0 items-center gap-2 rounded-xl bg-its-accent px-4 text-sm font-semibold text-white hover:bg-its-blue disabled:cursor-not-allowed disabled:bg-slate-400">
                    <span wire:loading.remove wire:target="send,generate,retry,useSuggestion">
                        Kirim <i class="fa-solid fa-paper-plane"></i>
                    </span>
                    <span wire:loading wire:target="send,generate,retry,useSuggestion">
                        <i class="fa-solid fa-circle-notch fa-spin"></i> Berpikir…
                    </span>
                </button>
            </div>
            @error('prompt')
                <p class="mt-1 px-2 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </form>
    </div>
</div>
