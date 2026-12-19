<?php

namespace App\Console\Commands;

use App\Services\UlContractExpiryNotifier;
use Illuminate\Console\Command;

class NotifyExpiringUlContracts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'contracts:notify-ul-expiring';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send expiring-contract notifications to active Manager UL and Pemantau UL accounts';

    /**
     * Execute the console command.
     */
    public function handle(UlContractExpiryNotifier $notifier): int
    {
        $sent = $notifier->notifyAllUlUsers();

        $this->info("Sent {$sent} expiring-contract notification(s).");

        return self::SUCCESS;
    }
}
