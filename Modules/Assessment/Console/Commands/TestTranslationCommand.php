<?php

namespace Modules\Assessment\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Modules\Assessment\Services\Translation\TranslatorFactory;

/**
 * Diagnose the assessment translation setup: show the active driver, check
 * reachability (for the Ollama driver), and run one sample translation through
 * the real pipeline so you can confirm it works before relying on it.
 *
 *   php artisan assessment:translation-test
 *   php artisan assessment:translation-test --driver=ollama --to=te
 */
class TestTranslationCommand extends Command
{
    protected $signature = 'assessment:translation-test
                            {--driver= : Override the driver just for this test (gemini|anthropic|google|ollama|null)}
                            {--to= : Target locale code (defaults to the first configured target)}
                            {--text=What is the largest organ of the human body? : Text to translate}';

    protected $description = 'Test the assessment translation driver: reachability + a sample translation.';

    public function handle(): int
    {
        if ($driverOverride = $this->option('driver')) {
            config(['assessment.translation.driver' => $driverOverride]);
        }

        $driver  = (string) config('assessment.translation.driver') ?: 'null';
        $source  = (string) config('assessment.translation.source', 'en');
        $targets = (array) config('assessment.translation.locales', []);
        $to      = (string) ($this->option('to') ?: ($targets[0] ?? 'hi'));

        $this->line("Driver:   <info>{$driver}</info>");
        $this->line("Source:   <info>{$source}</info>   Targets: <info>".(implode(', ', $targets) ?: '(none)')."</info>");
        $this->line("Sample:   <info>{$source}</info> → <info>{$to}</info>");

        if ($driver === 'ollama' && ! $this->pingOllama()) {
            return self::FAILURE;
        }

        $this->newLine();
        $this->line('Translating a sample question…');

        try {
            $out = TranslatorFactory::make()->translate([
                'question' => (string) $this->option('text'),
                'option_a' => 'Liver',
                'option_b' => 'Skin',
            ], $source, $to);

            $this->info('  ✓ translation succeeded');
            $this->line('    question: '.($out['question'] ?? ''));
            $this->line('    option_a: '.($out['option_a'] ?? ''));
            $this->line('    option_b: '.($out['option_b'] ?? ''));

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('  ✗ translation failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    /** Check the Ollama server is reachable and has the configured model. */
    private function pingOllama(): bool
    {
        // Ollama runs through the Laravel AI SDK, which reads its URL from config/ai.php (OLLAMA_URL).
        $endpoint = rtrim((string) config('ai.providers.ollama.url', 'http://localhost:11434'), '/');
        $model    = (string) config('assessment.translation.model');

        $this->line("Ollama:   endpoint <info>{$endpoint}</info>   model <info>{$model}</info>");

        try {
            $res = Http::connectTimeout(4)->timeout(8)->get($endpoint.'/api/tags');
        } catch (\Throwable $e) {
            $this->error('  ✗ cannot reach Ollama: '.$e->getMessage());
            $this->printOllamaHelp();

            return false;
        }

        if ($res->failed()) {
            $this->error("  ✗ {$endpoint}/api/tags returned HTTP {$res->status()}");
            $this->printOllamaHelp();

            return false;
        }

        $models = collect($res->json('models', []))->pluck('name')->all();
        $this->info('  ✓ reachable — models: '.(implode(', ', $models) ?: '(none)'));

        if ($model !== '' && ! in_array($model, $models, true)) {
            $this->warn("  ! model '{$model}' is not on the server. Pull it with:  ollama pull {$model}");
        }

        return true;
    }

    private function printOllamaHelp(): void
    {
        $this->newLine();
        $this->line('  If Ollama runs on Windows and this app runs in WSL:');
        $this->line('   1. On Windows set the env var  OLLAMA_HOST=0.0.0.0  and restart Ollama');
        $this->line('      (so it listens on all interfaces, not just 127.0.0.1).');
        $this->line('   2. Allow inbound TCP port 11434 through Windows Defender Firewall.');
        $this->line('   3. Set OLLAMA_URL to the Windows host IP — your WSL default gateway.');
        $this->line('      Find it with:  ip route | awk \'/default/{print $3}\'');
        $this->line('      then set e.g.  OLLAMA_URL=http://<that-ip>:11434  and run  php artisan config:clear');
    }
}
