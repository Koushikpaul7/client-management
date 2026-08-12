<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Services\ActivityLogger;
use App\Services\MailService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class BulkActionController extends Controller
{
    public function __construct(
        protected MailService $mailService,
        protected OrderService $orderService
    ) {}

    /**
     * Handle bulk actions for selected clients.
     */
    public function execute(Request $request): RedirectResponse
    {
        $request->validate([
            'client_ids' => ['required', 'array', 'min:1'],
            'client_ids.*' => ['exists:clients,id'],
            'action' => ['required', 'string', 'in:bulk_send_payment_reminders,bulk_send_expiry_warnings,bulk_suspend_services'],
        ]);

        $clientIds = $request->client_ids;
        $action = $request->action;
        $processedCount = 0;

        if ($action === 'bulk_send_payment_reminders') {
            $invoices = Invoice::whereIn('client_id', $clientIds)
                ->whereIn('status', ['unpaid', 'partially_paid', 'overdue'])
                ->with('client')
                ->get();

            foreach ($invoices as $invoice) {
                if ($invoice->client && $invoice->client->email) {
                    $this->mailService->sendOverdueReminder($invoice);
                    $processedCount++;
                }
            }

            $message = "Bulk Payment Reminders dispatched for {$processedCount} invoice(s).";
        } elseif ($action === 'bulk_send_expiry_warnings') {
            $today = Carbon::today();
            $orders = Order::whereIn('client_id', $clientIds)
                ->where('billing_cycle', '!=', 'one_time')
                ->whereIn('status', ['active', 'expiring_soon'])
                ->whereNotNull('expiry_date')
                ->where('expiry_date', '<=', $today->copy()->addDays(30))
                ->with('client')
                ->get();

            foreach ($orders as $order) {
                if ($order->client && $order->client->email) {
                    $this->mailService->sendExpiryWarning($order, 'expiry_30d');
                    $processedCount++;
                }
            }

            $message = "Bulk Expiry Warnings dispatched for {$processedCount} service(s).";
        } elseif ($action === 'bulk_suspend_services') {
            $orders = Order::whereIn('client_id', $clientIds)
                ->whereIn('status', ['active', 'expiring_soon', 'expired'])
                ->get();

            foreach ($orders as $order) {
                $this->orderService->toggleStatus($order);
                $processedCount++;
            }

            $message = "Bulk status update executed: {$processedCount} service(s) suspended.";
        } else {
            return redirect()->back()->withErrors(['error' => 'Invalid bulk action requested.']);
        }

        ActivityLogger::log('bulk_action_executed', 'Client', null, [
            'action' => $action,
            'client_count' => count($clientIds),
            'processed_count' => $processedCount,
        ]);

        return redirect()->back()->with('status', $message);
    }
}
