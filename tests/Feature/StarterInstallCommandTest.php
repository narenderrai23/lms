<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class StarterInstallCommandTest extends TestCase
{
    /** A throwaway folder holding the .env the command reads and rewrites. */
    private string $envDir;

    protected function setUp(): void
    {
        parent::setUp();

        // The command edits .env (DB_CONNECTION, DB_DATABASE) and makes
        // .env.backup. Never the developer's real ones: these tests used to
        // switch the project's .env to SQLite on every run.
        $this->envDir = sys_get_temp_dir().'/lms-starter-install-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->envDir);
        File::copy(base_path('.env.example'), $this->envPath());
        $this->app->useEnvironmentPath($this->envDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->envDir);

        parent::tearDown();
    }

    private function envPath(): string
    {
        return $this->envDir.'/.env';
    }

    private function envBackupPath(): string
    {
        return $this->envPath().'.backup';
    }

    public function test_starter_install_is_registered_as_an_artisan_command(): void
    {
        $commands = Artisan::all();

        $this->assertArrayHasKey('starter:install', $commands);
    }

    public function test_command_aborts_gracefully_when_user_declines_existing_env_confirmation(): void
    {
        // Remove backup so the "existing .env" branch triggers
        if (File::exists($this->envBackupPath())) {
            File::delete($this->envBackupPath());
        }

        $this->artisan('starter:install')
            ->expectsConfirmation('Do you want to continue? (A backup will be created)', 'no')
            ->assertSuccessful();
    }

    public function test_skip_db_seed_npm_flags_bypass_all_those_steps(): void
    {
        // Ensure .env.backup exists so the existing-env confirmation is skipped
        $createdBackup = false;

        if (! File::exists($this->envBackupPath())) {
            File::copy($this->envPath(), $this->envBackupPath());
            $createdBackup = true;
        }

        // --skip-db bypasses both DB type selection AND migrations,
        // so no database choice prompt should appear.
        $this->artisan('starter:install', [
            '--skip-db' => true,
            '--skip-seed' => true,
            '--skip-npm' => true,
        ])
            ->assertSuccessful();

        if ($createdBackup) {
            File::delete($this->envBackupPath());
        }
    }

    public function test_migration_choice_prompts_with_correct_options(): void
    {
        $createdBackup = false;

        if (! File::exists($this->envBackupPath())) {
            File::copy($this->envPath(), $this->envBackupPath());
            $createdBackup = true;
        }

        $this->artisan('starter:install', [
            '--skip-seed' => true,
            '--skip-npm' => true,
        ])
            ->expectsChoice(
                'Select database type',
                'SQLite',
                ['SQLite', 'MySQL', 'PostgreSQL']
            )
            ->expectsChoice(
                'How would you like to set up the database?',
                'skip',
                [
                    'fresh' => 'Fresh install — drop all tables and re-run all migrations (⚠️  destroys existing data)',
                    'migrate' => 'Run new migrations only — safe for existing data',
                    'skip' => 'Skip migrations',
                ]
            )
            ->assertFailed(); // skipping migrations means the inner block is not entered

        if ($createdBackup) {
            File::delete($this->envBackupPath());
        }
    }
}
