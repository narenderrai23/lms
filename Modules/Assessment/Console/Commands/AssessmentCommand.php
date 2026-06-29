<?php

namespace Modules\Assessment\Console\Commands;

use Illuminate\Console\Command;

class AssessmentCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:AssessmentCommand';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assessment Command description';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        return Command::SUCCESS;
    }
}
