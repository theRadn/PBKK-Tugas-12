<?php

namespace App\Jobs;

use App\Models\FileScan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Challenge 3: scans an uploaded source file in the background, line by line,
 * writing progress and log lines to the database for the UI to poll.
 */
class ScanFileJob implements ShouldQueue
{
    use Queueable;

    /** Rules applied to every line: label => regex. */
    private const RULES = [
        'Kemungkinan kredensial/secret' => '/(password|passwd|secret|api[_-]?key|token)\s*[:=>]+\s*[\'"][^\'"]{3,}[\'"]/i',
        'Sisa debug' => '/\b(dd|dump|var_dump|print_r|console\.log)\s*\(/',
        'Catatan TODO/FIXME' => '/\b(TODO|FIXME|HACK)\b/',
        'Query SQL mentah' => '/\b(DB::raw|whereRaw|selectRaw)\s*\(/',
    ];

    private const STEPS = 20;

    private const MAX_LOGS = 60;

    public int $tries = 1;

    public function __construct(public FileScan $scan, public int $stepDelayMs = 250) {}

    public function handle(): void
    {
        $scan = $this->scan;
        $lines = preg_split('/\R/', (string) Storage::get((string) $scan->path)) ?: [];
        $total = count($lines);
        $logs = ["Mulai memindai {$scan->filename} ({$total} baris)…"];
        $findings = 0;

        $scan->update(['status' => FileScan::RUNNING, 'total_lines' => $total, 'logs' => $logs]);

        $chunkSize = max(1, (int) ceil($total / self::STEPS));
        foreach (array_chunk($lines, $chunkSize, true) as $chunk) {
            foreach ($chunk as $index => $line) {
                foreach (self::RULES as $label => $pattern) {
                    if (preg_match($pattern, $line)) {
                        $findings++;
                        $logs[] = 'Baris '.($index + 1).": {$label}";
                    }
                }
                if (mb_strlen($line) > 120) {
                    $findings++;
                    $logs[] = 'Baris '.($index + 1).': Baris terlalu panjang ('.mb_strlen($line).' karakter)';
                }
            }

            $scan->update([
                'progress' => (int) floor((array_key_last($chunk) + 1) / max(1, $total) * 100),
                'findings' => $findings,
                'logs' => array_slice($logs, -self::MAX_LOGS),
            ]);

            // Simulates heavier analysis so the progress bar is visible in the demo.
            usleep($this->stepDelayMs * 1000);
        }

        $logs[] = $findings === 0
            ? 'Selesai. Tidak ada temuan.'
            : "Selesai. {$findings} temuan.";

        $this->finish(FileScan::DONE, $logs);
    }

    public function failed(?Throwable $exception): void
    {
        Log::warning('File scan failed.', ['exception_type' => $exception ? $exception::class : null]);
        $this->finish(FileScan::FAILED, [...($this->scan->logs ?? []), 'Gagal memindai file.']);
    }

    /** @param list<string> $logs */
    private function finish(string $status, array $logs): void
    {
        Storage::delete((string) $this->scan->path);

        $this->scan->update([
            'status' => $status,
            'progress' => $status === FileScan::DONE ? 100 : $this->scan->progress,
            'path' => null,
            'logs' => array_slice($logs, -self::MAX_LOGS),
        ]);
    }
}
