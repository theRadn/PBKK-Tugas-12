<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AI Chat Hub · PBKK ITS</title>
    @vite(['resources/css/app.css', 'resources/js/workspace.js'])
    @livewireStyles
</head>
<body class="h-dvh overflow-hidden bg-slate-100 font-sans text-slate-800 antialiased"
      x-data="{ sidebar: false, code: window.innerWidth >= 1280 }">

    <div class="flex h-full flex-col">
        {{-- Top bar --}}
        <header class="flex h-14 shrink-0 items-center gap-3 border-b border-slate-200 bg-white px-4">
            <button type="button" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
                    x-on:click="sidebar = !sidebar" aria-label="Daftar obrolan">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="flex items-center gap-2">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-its-accent text-white">
                    <i class="fa-solid fa-robot text-sm"></i>
                </span>
                <div class="leading-tight">
                    <p class="text-sm font-bold text-slate-900">AI Chat Hub</p>
                    <p class="hidden text-[11px] text-slate-500 sm:block">Workspace Agentic AI · PBKK ITS</p>
                </div>
            </div>

            <div class="ml-auto flex items-center gap-2">
                <button type="button"
                        class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50"
                        x-on:click="code = !code" x-bind:class="code && 'bg-slate-100'">
                    <i class="fa-solid fa-code"></i>
                    <span class="hidden sm:inline">Panel Kode</span>
                </button>
                <span class="hidden items-center gap-2 text-sm text-slate-600 sm:flex">
                    <i class="fa-regular fa-circle-user"></i> {{ auth()->user()->name }}
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg px-3 py-1.5 text-xs font-medium text-slate-500 hover:bg-red-50 hover:text-red-600">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        <span class="hidden sm:inline">Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <div class="relative flex min-h-0 flex-1">
            {{-- Left: conversations (drawer on mobile) --}}
            <div class="absolute inset-0 z-20 bg-slate-900/30 lg:hidden" x-show="sidebar" x-cloak x-on:click="sidebar = false"></div>
            <aside class="absolute inset-y-0 left-0 z-30 flex w-72 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform lg:static lg:translate-x-0"
                   x-bind:class="sidebar && 'translate-x-0'"
                   x-on:conversation-selected.window="sidebar = false"
                   x-on:conversation-new.window="sidebar = false"
                   x-on:use-prompt.window="sidebar = false">
                <div class="min-h-0 flex-1">
                    <livewire:workspace.conversation-sidebar />
                </div>
                <livewire:workspace.file-scanner />
            </aside>

            {{-- Center: chat --}}
            <main class="min-w-0 flex-1">
                <livewire:workspace.chat-box />
            </main>

            {{-- Right: code visualizer (drawer below xl) --}}
            <aside class="absolute inset-y-0 right-0 z-30 w-full max-w-xl border-l border-slate-800 bg-slate-900 xl:static xl:w-[34rem] xl:max-w-none"
                   x-show="code" x-cloak x-transition.opacity>
                <livewire:workspace.code-panel />
            </aside>
        </div>
    </div>

    @livewireScripts
</body>
</html>
