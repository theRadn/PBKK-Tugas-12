<?php

namespace App\Livewire\Workspace;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Right panel (Challenge 2): code blocks of an AI answer with syntax highlighting.
 *
 * Listens: show-code (from ChatBox or a "Lihat kode" button in a bubble)
 */
class CodePanel extends Component
{
    #[Locked]
    public ?int $messageId = null;

    #[On('show-code')]
    public function show(?int $messageId = null): void
    {
        $this->messageId = $messageId;
    }

    public function render(): View
    {
        $message = $this->messageId
            ? Auth::user()->chatMessages()->find($this->messageId)
            : null;

        return view('livewire.workspace.code-panel', [
            'blocks' => $message?->codeBlocks() ?? [],
        ]);
    }
}
