<?php

use App\Jobs\ScanFileJob;
use App\Livewire\Workspace\ChatBox;
use App\Livewire\Workspace\CodePanel;
use App\Livewire\Workspace\ConversationSidebar;
use App\Livewire\Workspace\FileScanner;
use App\Models\ChatMessage;
use App\Models\FileScan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Http::preventStrayRequests();
    config([
        'llm.provider' => 'ollama', 'llm.ollama.url' => 'http://ollama.test',
        'llm.ollama.model' => 'llama-test', 'llm.fallback_enabled' => false,
    ]);
});

function fakeOllamaAnswer(string $answer): void
{
    Http::fake(['ollama.test/*' => Http::response(
        json_encode(['model' => 'llama-test', 'message' => ['content' => $answer], 'done' => false])."\n"
        .json_encode(['model' => 'llama-test', 'done' => true, 'prompt_eval_count' => 5, 'eval_count' => 7])."\n",
    )]);
}

test('guests are redirected to login', function () {
    $this->get('/workspace')->assertRedirect('/login');
});

test('logged in users see the workspace with all three components', function () {
    $this->actingAs(User::factory()->create())
        ->get('/workspace')
        ->assertOk()
        ->assertSeeLivewire(ConversationSidebar::class)
        ->assertSeeLivewire(ChatBox::class)
        ->assertSeeLivewire(CodePanel::class);
});

test('prompt and AI answer are stored in order for the active user', function () {
    $user = User::factory()->create();
    fakeOllamaAnswer("Contoh:\n```php\necho 1;\n```");

    Livewire::actingAs($user)->test(ChatBox::class)
        ->set('prompt', 'Halo AI')
        ->call('send')
        ->assertSet('pendingPrompt', 'Halo AI')
        ->assertDispatched('conversation-updated')
        ->call('generate')
        ->assertSet('pendingPrompt', null)
        ->assertDispatched('show-code');

    $messages = ChatMessage::orderBy('id')->get();
    expect($messages)->toHaveCount(2)
        ->and($messages[0]->only('role', 'content', 'user_id'))->toBe(['role' => 'user', 'content' => 'Halo AI', 'user_id' => $user->id])
        ->and($messages[1]->role)->toBe('assistant')
        ->and($messages[1]->user_id)->toBe($user->id)
        ->and($messages[1]->tokens)->toBe(12)
        ->and($messages[1]->codeBlocks())->toBe([['lang' => 'php', 'code' => 'echo 1;']]);
});

test('a second send is ignored while the AI is still answering', function () {
    Livewire::actingAs(User::factory()->create())->test(ChatBox::class)
        ->set('prompt', 'Pertama')->call('send')
        ->set('prompt', 'Kedua')->call('send');

    expect(ChatMessage::pluck('content')->all())->toBe(['Pertama']);
});

test('an AI failure keeps the prompt and shows an error instead of crashing', function () {
    Http::fake(['ollama.test/*' => Http::response('', 500)]);

    Livewire::actingAs(User::factory()->create())->test(ChatBox::class)
        ->set('prompt', 'Halo')->call('send')->call('generate')
        ->assertSet('pendingPrompt', null)
        ->assertSee('AI belum bisa menjawab');

    expect(ChatMessage::count())->toBe(1);
});

test('empty prompts are rejected', function () {
    Livewire::actingAs(User::factory()->create())->test(ChatBox::class)
        ->set('prompt', '')->call('send')
        ->assertHasErrors('prompt');
});

test('users cannot open or delete another user\'s conversation', function () {
    $owner = User::factory()->create();
    $conversation = $owner->conversations()->create(['title' => 'Rahasia']);
    $intruder = User::factory()->create();

    Livewire::actingAs($intruder)->test(ChatBox::class)
        ->dispatch('conversation-selected', id: $conversation->id)
        ->assertNotFound();

    Livewire::actingAs($intruder)->test(ConversationSidebar::class)
        ->call('delete', $conversation->id)
        ->assertNotFound();

    Livewire::actingAs($intruder)->test(ConversationSidebar::class)
        ->assertDontSee('Rahasia');

    expect($conversation->fresh())->not->toBeNull();
});

test('code panel only shows code from the user\'s own messages', function () {
    $owner = User::factory()->create();
    $message = $owner->conversations()->create(['title' => 'x'])->messages()->create([
        'user_id' => $owner->id, 'role' => 'assistant', 'content' => "```html\n<p>hai</p>\n```",
    ]);

    Livewire::actingAs($owner)->test(CodePanel::class)
        ->dispatch('show-code', messageId: $message->id)
        ->assertSee('&lt;p&gt;hai&lt;/p&gt;', false);

    Livewire::actingAs(User::factory()->create())->test(CodePanel::class)
        ->dispatch('show-code', messageId: $message->id)
        ->assertDontSee('hai');
});

test('uploading a file queues a scan that the job completes with findings', function () {
    Storage::fake('local');
    Queue::fake();
    $user = User::factory()->create();
    $file = UploadedFile::fake()->createWithContent('demo.php', "<?php\n\$password = 'rahasia123';\ndd(\$x); // TODO hapus\n");

    Livewire::actingAs($user)->test(FileScanner::class)
        ->set('upload', $file)
        ->call('start')
        ->assertHasNoErrors()
        ->assertSee('demo.php')
        ->assertSee('Menunggu queue worker');

    $scan = FileScan::sole();
    expect($scan->user_id)->toBe($user->id)->and($scan->status)->toBe('queued');
    Queue::assertPushed(ScanFileJob::class);

    (new ScanFileJob($scan, stepDelayMs: 0))->handle();

    $scan->refresh();
    expect($scan->status)->toBe('done')
        ->and($scan->progress)->toBe(100)
        ->and($scan->findings)->toBe(3)
        ->and($scan->path)->toBeNull()
        ->and(implode("\n", $scan->logs))->toContain('Baris 2: Kemungkinan kredensial/secret');
});

test('scanner rejects non-code files', function () {
    Storage::fake('local');

    Livewire::actingAs(User::factory()->create())->test(FileScanner::class)
        ->set('upload', UploadedFile::fake()->create('foto.exe', 10))
        ->call('start')
        ->assertHasErrors('upload');
});

test('scanner only shows the user\'s own scans and can prefill the chat prompt', function () {
    $owner = User::factory()->create();
    $owner->fileScans()->create(['filename' => 'milik-owner.php', 'status' => 'done', 'progress' => 100,
        'findings' => 1, 'logs' => ['Mulai', 'Baris 3: Sisa debug']]);

    Livewire::actingAs(User::factory()->create())->test(FileScanner::class)
        ->assertDontSee('milik-owner.php');

    Livewire::actingAs($owner)->test(FileScanner::class)
        ->assertSee('milik-owner.php')
        ->call('askAi')
        ->assertDispatched('use-prompt');

    Livewire::actingAs($owner)->test(ChatBox::class)
        ->dispatch('use-prompt', prompt: 'Jelaskan temuan ini')
        ->assertSet('prompt', 'Jelaskan temuan ini');
});

test('fallback chain moves from ollama to senopati to gemini', function () {
    config([
        'llm.fallback_enabled' => true, 'llm.fallback_order' => 'ollama,senopati,gemini',
        'llm.senopati.url' => 'https://senopati.test/v1/chat/completions', 'llm.senopati.key' => 'k', 'llm.senopati.model' => 's',
        'llm.gemini.url' => 'https://gemini.test/v1/chat/completions', 'llm.gemini.key' => 'k', 'llm.gemini.model' => 'gemini-test',
    ]);
    Http::fake([
        'ollama.test/*' => Http::response('', 500),
        'senopati.test/*' => Http::response('', 503),
        'gemini.test/*' => Http::response(
            'data: '.json_encode(['model' => 'gemini-test', 'choices' => [['delta' => ['content' => 'Halo dari Gemini']]]])."\n\n"
            ."data: [DONE]\n\n",
        ),
    ]);

    $events = iterator_to_array(app(App\Services\LlmService::class)->stream('Hai'), false);
    $result = collect($events)->firstWhere('type', 'result');

    expect(collect($events)->where('type', 'fallback')->pluck('provider')->all())->toBe(['senopati', 'gemini'])
        ->and($result['provider'])->toBe('gemini')
        ->and($result['jawaban_ai'])->toBe('Halo dari Gemini')
        ->and($result['fallback_used'])->toBeTrue();
});
