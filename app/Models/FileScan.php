<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $filename
 * @property string|null $path
 * @property string $status
 * @property int $progress
 * @property int $total_lines
 * @property int $findings
 * @property list<string>|null $logs
 */
class FileScan extends Model
{
    public const QUEUED = 'queued';

    public const RUNNING = 'running';

    public const DONE = 'done';

    public const FAILED = 'failed';

    protected $fillable = [
        'filename', 'path', 'status', 'progress', 'total_lines', 'findings', 'logs',
    ];

    protected function casts(): array
    {
        return [
            'progress' => 'integer',
            'total_lines' => 'integer',
            'findings' => 'integer',
            'logs' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::QUEUED, self::RUNNING], true);
    }
}
