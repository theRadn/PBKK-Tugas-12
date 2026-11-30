<?php

namespace App\Livewire\Workspace;

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Services\LlmService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Throwable;

/**
 * Center panel: message bubbles, the prompt box and the AI call.
 *
 * Sending is split into two requests so the user's bubble appears instantly:
 *   1. send()     saves the prompt and re-renders,
 *   2. generate() calls the LLM and streams the answer with wire:stream.
 *
 * Emits:   conversation-updated, show-code
 * Listens: conversation-selected, conversation-new (from ConversationSidebar),
 *          use-prompt (from FileScanner)
 */
class ChatBox extends Component
{
    public const SUGGESTIONS = [
        'Berikan ide proyek PBKK untuk membantu kegiatan mahasiswa ITS.',
        'Buatkan contoh migration dan model Laravel untuk tabel peminjaman ruang.',
        'Buat halaman login sederhana dengan HTML dan CSS.',
    ];

    private const HISTORY_LIMIT = 20;

    #[Locked]
    public ?int $conversationId = null;

    /** Prompt waiting for an AI answer; non-null means "AI is thinking". */
    #[Locked]
    public ?string $pendingPrompt = null;

    #[Locked]
    public ?string $error = null;

    #[Validate('required|string|max:2000', message: [
        'required' => 'Prompt tidak boleh kosong.',
        'max' => 'Prompt maksimal 2000 karakter.',
    ])]
    public string $prompt = '';

    #[On('conversation-selected')]
    public function open(int $id): void
    {
        $this->conversationId = $this->findConversation($id)->id;
        $this->reset('pendingPrompt', 'error', 'prompt');
        $this->showLatestCode();
    }

    #[On('conversation-new')]
    public function startNew(): void
    {
        $this->reset('conversationId', 'pendingPrompt', 'error', 'prompt');
        $this->dispatch('show-code', messageId: null);
    }

    /** Prefill the prompt box (e.g. from FileScanner's "Tanya AI" button). */
    #[On('use-prompt')]
    public function usePrompt(string $prompt): void
    {
        if ($this->pendingPrompt === null) {
            $this->prompt = Str::limit($prompt, 2000, '');
        }
    }

    public function useSuggestion(int $index): void
    {
        $this->prompt = self::SUGGESTIONS[$index] ?? '';
        $this->send();
    }

    public function send(): void
    {
        if ($this->pendingPrompt !== null) {
            return; // An answer is still being generated.
        }

        $this->validate();
        $text = trim($this->prompt);

        $conversation = $this->conversationId
            ? $this->findConversation($this->conversationId)
            : Auth::user()->conversations()->create(['title' => Str::limit($text, 60)]);

        $conversation->messages()->create([
            'user_id' => Auth::id(),
            'role' => ChatMessage::ROLE_USER,
            'content' => $text,
        ]);

        $this->conversationId = $conversation->id;
        $this->pendingPrompt = $text;
        $this->reset('prompt', 'error');
        $this->dispatch('conversation-updated', id: $conversation->id);

        $this->askAi();
    }

    /** Re-ask the AI when the last prompt failed to get an answer. */
    public function retry(): void
    {
        if ($this->pendingPrompt !== null || $this->conversationId === null) {
            return;
        }

        $last = $this->findConversation($this->conversationId)->messages()->reorder()->latest('id')->first();
        if ($last?->isUser()) {
            $this->pendingPrompt = $last->content;
            $this->error = null;
            $this->askAi();
        }
    }

    public function generate(LlmService $llm): void
    {
        if ($this->pendingPrompt === null || $this->conversationId === null) {
            return;
        }

        // Leave room for a slow model plus an Ollama -> Senopati fallback.
        set_time_limit(2 * ((int) config('llm.timeout') + (int) config('llm.connect_timeout')) + 15);

        $conversation = $this->findConversation($this->conversationId);
        $prompt = $this->pendingPrompt;

        try {
            $result = null;
            foreach ($llm->stream($prompt, null, $this->history($conversation)) as $event) {
                if ($event['type'] === 'delta') {
                    // Challenge 1: push each token to the browser as it arrives.
                    // wire:stream inserts HTML, so escape the raw model output.
                    $this->stream(content: e($event['text']), name: 'answer');
                } elseif ($event['type'] === 'result') {
                    $result = $event;
                }
            }

            if ($result === null) {
                throw new \RuntimeException('AI did not return an answer.');
            }

            $answer = $conversation->messages()->create([
                'user_id' => Auth::id(),
                'role' => ChatMessage::ROLE_ASSISTANT,
                'content' => $result['jawaban_ai'],
                'provider' => $result['provider'],
                'model' => $result['model_used'],
                'tokens' => $result['token_consumed'],
                'fallback_used' => $result['fallback_used'] ?? false,
            ]);

            $this->dispatch('show-code', messageId: $answer->id);
        } catch (Throwable $exception) {
            // Never log the prompt, keys or upstream bodies.
            Log::warning('Workspace chat failed.', ['exception_type' => $exception::class]);
            $this->error = 'AI belum bisa menjawab. Semua provider (Ollama, Senopati, Gemini) gagal, coba lagi sebentar.';
        } finally {
            $this->pendingPrompt = null;
        }

        $this->dispatch('conversation-updated', id: $conversation->id);
    }

    public function render(): View
    {
        /** @var Collection<int, ChatMessage> $messages */
        $messages = $this->conversationId
            ? $this->findConversation($this->conversationId)->messages()->get()
            : collect();

        // A saved prompt without an answer (e.g. the AI failed) can be retried.
        $unanswered = $this->pendingPrompt === null && $messages->last()?->isUser();

        return view('livewire.workspace.chat-box', [
            'messages' => $messages,
            'unanswered' => (bool) $unanswered,
            'suggestions' => self::SUGGESTIONS,
        ]);
    }

    /**
     * Second round-trip that calls the AI. Delayed past Livewire's 5ms request
     * buffer so the sidebar refresh is sent separately and is not held back
     * by the long streaming response.
     */
    private function askAi(): void
    {
        $this->js('setTimeout(() => $wire.generate(), 30)');
    }

    /** Only ever load conversations owned by the logged-in user. */
    private function findConversation(int $id): Conversation
    {
        return Auth::user()->conversations()->findOrFail($id);
    }

    /**
     * Earlier turns for multi-turn memory (excludes the pending prompt itself).
     *
     * @return array<int, array{role: string, content: string}>
     */
    private function history(Conversation $conversation): array
    {
        return $conversation->messages()->reorder()->latest('id')
            ->skip(1)->take(self::HISTORY_LIMIT)->get()
            ->reverse()
            ->map(fn (ChatMessage $message) => [
                'role' => $message->role,
                'content' => $message->visibleContent(),
            ])
            ->values()
            ->all();
    }

    private function showLatestCode(): void
    {
        $latest = $this->findConversation((int) $this->conversationId)->messages()->reorder()
            ->where('role', ChatMessage::ROLE_ASSISTANT)
            ->latest('id')
            ->first();

        $this->dispatch('show-code', messageId: $latest?->id);
    }
}
