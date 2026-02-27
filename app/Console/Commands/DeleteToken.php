<?php

namespace App\Console\Commands;

use App\Models\ScanToken;
use Illuminate\Console\Command;

class DeleteToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:delete-token';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        ScanToken::where('expires_at', '<', now())->delete();
    }
}
