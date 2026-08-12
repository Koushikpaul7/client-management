<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Order;
use App\Services\MailService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendExpiryAndOverdueReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reminders:send-notifications';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send daily automated email notifications for expiring orders (30d, 15d, 3d) and overdue invoices.';

    /**
     * Execute the console command.
     */
    public function handle(MailService $mailService): int
    {
        $today = Carbon::today();
        $this->info('Starting automated email notifications check...');

        // 1. Expiration Warnings
        $stages = [
            'expiry_30d' => 30,
            'expiry_15d' => 15,
            'expiry_3d' => 3,
        ];

        $expirySentCount = 0;
        foreach ($stages as $stageKey => $days) {
            $targetDate = $today->copy()->addDays($days);
            $orders = Order::where('status', 'active')
                ->where('billing_cycle', '!=', 'one_time')
                ->whereDate('expiry_date', $targetDate)
                ->with('client')
                ->get();

            foreach ($orders as $order) {
                if ($order->client && $order->client->email) {
                    $mailService->sendExpiryWarning($order, $stageKey);
                    $expirySentCount++;
                }
            }
        }

        // 2. Overdue Invoice Reminders
        $overdueInvoices = Invoice::where('status', '!=', 'paid')
            ->whereDate('due_date', '<', $today)
            ->with('client')
            ->get();

        $overdueSentCount = 0;
        foreach ($overdueInvoices as $invoice) {
            if ($invoice->client && $invoice->client->email) {
                $mailService->sendOverdueReminder($invoice);
                $overdueSentCount++;
            }
        }

        $this->info("Completed sending notifications. Expiry Mails: {$expirySentCount}, Overdue Mails: {$overdueSentCount}.");

        return Command::SUCCESS;
    }
}
