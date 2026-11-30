<?php

namespace App\Livewire\Workspace;

use App\Models\Conversation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Left panel: the logged-in user's conversation list.
 *
 * Emits:   conversation-selected, conversation-new
 * Listens: conversation-updated (from ChatBox)
 */
class ConversationSidebar extends Component
{
    #[Locked]
    public ?int $activeId = null;

    /** @return Collection<int, Conversation> */
    #[Computed]
    public function conversations(): Collection
    {
        return Auth::user()->conversations()
            ->withCount('messages')
            ->latest('updated_at')
            ->latest('id')
            ->get();
    }

    public function select(int $id): void
    {
        $conversation = Auth::user()->conversations()->findOrFail($id);

        $this->activeId = $conversation->id;
        $this->dispatch('conversation-selected', id: $conversation->id);
    }

    public function newChat(): void
    {
        $this->activeId = null;
        $this->dispatch('conversation-new');
    }

    public function delete(int $id): void
    {
        Auth::user()->conversations()->findOrFail($id)->delete();

        if ($this->activeId === $id) {
            $this->newChat();
        }
    }

    #[On('conversation-updated')]
    public function markActive(int $id): void
    {
        // Re-render refreshes the list (new title, new order, message count).
        $this->activeId = $id;
    }

    public function render(): View
    {
        return view('livewire.workspace.conversation-sidebar');
    }
}
