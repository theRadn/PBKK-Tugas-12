<?php

namespace App\Livewire\Workspace;

use App\Jobs\ScanFileJob;
use App\Models\FileScan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Challenge 3: upload a source file, scan it in a queued job and follow the
 * progress with wire:poll (polling only runs while the scan is active).
 *
 * Emits: use-prompt (to ChatBox, to ask the AI about the findings)
 */
class FileScanner extends Component
{
    use WithFileUploads;

    private const EXTENSIONS = 'php,js,ts,vue,html,css,sql,json,xml,yml,yaml,md,txt,py,java,go,env,log';

    /** @var UploadedFile|null */
    #[Validate('required|file|max:1024|extensions:'.self::EXTENSIONS, message: [
        'required' => 'Pilih file terlebih dahulu.',
        'max' => 'Ukuran file maksimal 1 MB.',
        'extensions' => 'Hanya file kode/teks yang bisa dipindai.',
    ])]
    public $upload;

    #[Locked]
    public ?int $scanId = null;

    public function mount(): void
    {
        $this->scanId = Auth::user()->fileScans()->latest('id')->value('id');
    }

    private function currentScan(): ?FileScan
    {
        return $this->scanId ? Auth::user()->fileScans()->find($this->scanId) : null;
    }

    public function start(): void
    {
        if ($this->currentScan()?->isActive()) {
            return; // One scan at a time.
        }

        $this->validate();

        $scan = Auth::user()->fileScans()->create([
            'filename' => Str::limit($this->upload->getClientOriginalName(), 100),
            'path' => $this->upload->store('scans'),
            'status' => FileScan::QUEUED,
        ]);

        ScanFileJob::dispatch($scan);

        $this->scanId = $scan->id;
        $this->reset('upload');
    }

    public function askAi(): void
    {
        $scan = $this->currentScan();
        if ($scan === null || $scan->status !== FileScan::DONE) {
            return;
        }

        $this->dispatch('use-prompt', prompt: "Saya memindai file {$scan->filename} dan menemukan:\n"
            .implode("\n", array_slice($scan->logs ?? [], 1, 15))
            ."\nJelaskan risikonya dan cara memperbaikinya di Laravel.");
    }

    public function render(): View
    {
        return view('livewire.workspace.file-scanner', ['scan' => $this->currentScan()]);
    }
}
