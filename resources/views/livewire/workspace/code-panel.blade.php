<div class="flex h-full flex-col text-slate-200">
    <div class="flex h-12 shrink-0 items-center gap-2 border-b border-slate-800 px-4">
        <i class="fa-solid fa-code text-sky-400"></i>
        <h2 class="text-sm font-semibold">Code Visualizer</h2>
        <button type="button" class="ml-auto rounded p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white"
                x-on:click="code = false" aria-label="Tutup panel kode">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    @if ($blocks === [])
        <div class="flex flex-1 flex-col items-center justify-center px-8 text-center text-sm text-slate-500">
            <i class="fa-solid fa-file-code mb-3 text-3xl"></i>
            Blok kode (<code class="text-slate-400">```html … ```</code>) dari jawaban AI akan tampil di sini dengan syntax highlighting.
        </div>
    @else
        {{-- New key per message => fresh DOM, so highlighting re-runs only when content changes --}}
        <div wire:key="blocks-{{ $messageId }}" wire:ignore class="flex min-h-0 flex-1 flex-col"
             x-data="{ tab: 0, preview: false, copied: false }">
            <div class="flex shrink-0 gap-1 overflow-x-auto border-b border-slate-800 px-2 pt-2">
                @foreach ($blocks as $i => $block)
                    <button type="button" x-on:click="tab = {{ $i }}; preview = false"
                            class="rounded-t-lg px-3 py-1.5 font-mono text-xs"
                            x-bind:class="tab === {{ $i }} ? 'bg-slate-800 text-white' : 'text-slate-400 hover:text-white'">
                        {{ $i + 1 }}. {{ $block['lang'] }}
                    </button>
                @endforeach
            </div>

            @foreach ($blocks as $i => $block)
                <div x-show="tab === {{ $i }}" class="flex min-h-0 flex-1 flex-col">
                    <div class="flex shrink-0 items-center gap-2 px-3 py-2 text-xs">
                        @if (in_array($block['lang'], ['html', 'xml', 'svg'], true))
                            <button type="button" x-on:click="preview = !preview"
                                    class="rounded-md border border-slate-700 px-2 py-1 hover:bg-slate-800">
                                <span x-text="preview ? 'Lihat kode' : 'Pratinjau HTML'"></span>
                            </button>
                        @endif
                        <button type="button" class="ml-auto rounded-md border border-slate-700 px-2 py-1 hover:bg-slate-800"
                                x-on:click="navigator.clipboard.writeText($refs.code{{ $i }}.textContent); copied = true; setTimeout(() => copied = false, 1500)">
                            <i class="fa-regular fa-copy"></i> <span x-text="copied ? 'Tersalin!' : 'Salin'"></span>
                        </button>
                    </div>

                    <pre x-show="! preview" class="min-h-0 flex-1 overflow-auto px-4 pb-4 text-[13px] leading-relaxed"><code x-ref="code{{ $i }}" x-init="hub.highlight($el)" class="language-{{ $block['lang'] }}">{{ $block['code'] }}</code></pre>

                    @if (in_array($block['lang'], ['html', 'xml', 'svg'], true))
                        {{-- Empty sandbox: no scripts, no same-origin access --}}
                        <iframe x-show="preview" x-cloak sandbox srcdoc="{{ $block['code'] }}"
                                class="m-3 min-h-0 flex-1 rounded-lg bg-white"></iframe>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
