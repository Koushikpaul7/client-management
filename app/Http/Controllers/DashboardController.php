<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected OrderService $orderService) {}

    /**
     * Display the Executive Command Center Dashboard with KPI metrics and filtered client roster.
     */
    public function index(Request $request): View
    {
        $this->orderService->recalculateAllOrders();

        $today = Carbon::today();

        // 1. Executive KPI Metrics
        $unpaidInvoices = Invoice::whereIn('status', ['unpaid', 'partially_paid', 'overdue'])->get();
        $outstandingDues = $unpaidInvoices->sum(fn ($inv) => max(0, $inv->total_amount - $inv->paid_amount));

        $expiringServicesCount = Order::where('status', 'active')
            ->where('billing_cycle', '!=', 'one_time')
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$today, $today->copy()->addDays(30)])
            ->count() + Order::where('status', 'expiring_soon')->count();

        $monthlyOrderSum = (float) Order::where('status', 'active')
            ->where('billing_cycle', 'monthly')
            ->sum('amount');

        $yearlyOrderSum = (float) Order::where('status', 'active')
            ->where('billing_cycle', 'yearly')
            ->sum('amount');

        $expectedMonthlyRevenue = $monthlyOrderSum + ($yearlyOrderSum / 12);

        $activeClientsCount = Client::where('status', 'active')->count();
        $activeServicesCount = Order::where('status', 'active')->count();

        // 2. Command Center Data Table Roster Query
        $query = Client::with(['orders.customValues.customField', 'invoices', 'mailLogs'])->latest();

        $search = $request->query('search');
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhereHas('orders', function ($oq) use ($search) {
                        $oq->where('service_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('orders.customValues', function ($cvq) use ($search) {
                        $cvq->where('value', 'like', "%{$search}%");
                    });
            });
        }

        $tab = $request->query('tab', 'all');
        if ($tab === 'overdue') {
            $query->whereHas('invoices', function ($iq) use ($today) {
                $iq->where('status', 'overdue')
                    ->orWhere(function ($sub) use ($today) {
                        $sub->whereIn('status', ['unpaid', 'partially_paid'])
                            ->where('due_date', '<', $today);
                    });
            });
        } elseif ($tab === 'expiring_soon') {
            $query->whereHas('orders', function ($oq) use ($today) {
                $oq->where('status', 'expiring_soon')
                    ->orWhere(function ($sub) use ($today) {
                        $sub->where('billing_cycle', '!=', 'one_time')
                            ->whereNotNull('expiry_date')
                            ->whereBetween('expiry_date', [$today, $today->copy()->addDays(30)]);
                    });
            });
        } elseif ($tab === 'active') {
            $query->where('status', 'active');
        }

        $clients = $query->paginate(15)->withQueryString();

        return view('dashboard', compact(
            'outstandingDues',
            'expiringServicesCount',
            'expectedMonthlyRevenue',
            'activeClientsCount',
            'activeServicesCount',
            'clients',
            'tab',
            'search'
        ));
    }
}
