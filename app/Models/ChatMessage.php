<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $conversation_id
 * @property int $user_id
 * @property string $role
 * @property string $content
 * @property string|null $provider
 * @property string|null $model
 * @property int|null $tokens
 * @property bool $fallback_used
 */
class ChatMessage extends Model
{
    public const ROLE_USER = 'user';

    public const ROLE_ASSISTANT = 'assistant';

    protected $fillable = [
        'user_id', 'role', 'content', 'provider', 'model', 'tokens', 'fallback_used',
    ];

    /**
     * Bump the conversation's updated_at so the sidebar sorts by activity.
     *
     * @var list<string>
     */
    protected $touches = ['conversation'];

    protected function casts(): array
    {
        return ['tokens' => 'integer', 'fallback_used' => 'boolean'];
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    /** Answer text without the model's hidden <think> reasoning block. */
    public function visibleContent(): string
    {
        return trim((string) preg_replace('/<think>.*?(<\/think>|$)/s', '', $this->content));
    }

    /** Markdown rendered to safe HTML (raw HTML from the model is escaped). */
    public function html(): string
    {
        return Str::markdown($this->visibleContent(), [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * Fenced code blocks (```lang ... ```) found in the answer.
     *
     * @return list<array{lang: string, code: string}>
     */
    public function codeBlocks(): array
    {
        preg_match_all('/```([\w+#.-]*)[^\n]*\n(.*?)```/s', $this->visibleContent(), $matches, PREG_SET_ORDER);

        return array_map(fn (array $match) => [
            'lang' => strtolower($match[1]) ?: 'text',
            'code' => rtrim($match[2]),
        ], $matches);
    }
}
