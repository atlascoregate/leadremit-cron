<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Controllers\User\WebhookController;

class ProcessWebhook extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'webhook:run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command runs both payin and payout hooks';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $crona = (new WebhookController)->processWebhook();
        echo "{$crona['payout']} {$crona['payin']}";
        return 0;
    }
}
