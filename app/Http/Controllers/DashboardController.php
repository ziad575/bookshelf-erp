<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Branch;
use App\Models\InventoryMovement;
use App\Models\PurchaseOrder;
use App\Models\ReorderLevel;
use App\Models\Sale;
use App\Models\SalesReturn;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $isStaff = $user->role === 'staff';
        $staffBranchId = $isStaff ? (int) $user->branch_id : null;

        if ($isStaff && ! $staffBranchId) {
            abort(403, 'حسابك غير مرتبط بفرع.');
        }

        $today = now()->toDateString();
        $weekStart = now()->subDays(6)->toDateString();
        $nextWeek = now()->addDays(7)->toDateString();

        $todaySales = Sale::where('status', 'completed')
            ->whereDate('sold_at', $today);

        if ($isStaff) {
            $todaySales->where('branch_id', $staffBranchId);
        }

        $salesCountToday = (clone $todaySales)->count();
        $salesTotalTodayFils = (clone $todaySales)->sum('total_fils');
        $salesByPaymentMethod = (clone $todaySales)
            ->selectRaw('payment_method, COUNT(*) as transaction_count, COALESCE(SUM(total_fils), 0) as total_fils')
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $todayReturns = SalesReturn::whereDate('returned_at', $today);

        if ($isStaff) {
            $todayReturns->where('branch_id', $staffBranchId);
        }

        $refundTotalTodayFils = (clone $todayReturns)->sum('refund_total_fils');

        $weeklySalesQuery = Sale::query()
            ->where('status', 'completed')
            ->whereDate('sold_at', '>=', $weekStart)
            ->whereDate('sold_at', '<=', $today);

        $weeklyReturnsQuery = SalesReturn::query()
            ->whereDate('returned_at', '>=', $weekStart)
            ->whereDate('returned_at', '<=', $today);

        if ($isStaff) {
            $weeklySalesQuery->where('branch_id', $staffBranchId);
            $weeklyReturnsQuery->where('branch_id', $staffBranchId);
        }

        $weeklySalesByDate = (clone $weeklySalesQuery)
            ->selectRaw('DATE(sold_at) as report_date, COALESCE(SUM(total_fils), 0) as total_fils')
            ->groupBy('report_date')
            ->get()
            ->keyBy('report_date');

        $weeklyReturnsByDate = (clone $weeklyReturnsQuery)
            ->selectRaw('DATE(returned_at) as report_date, COALESCE(SUM(refund_total_fils), 0) as total_fils')
            ->groupBy('report_date')
            ->get()
            ->keyBy('report_date');

        $weeklySalesTrend = collect(range(6, 0))
            ->map(function (int $daysAgo) use ($weeklySalesByDate, $weeklyReturnsByDate) {
                $date = now()->subDays($daysAgo)->toDateString();

                return [
                    'date' => $date,
                    'sales_total_fils' => (int) ($weeklySalesByDate->get($date)->total_fils ?? 0),
                    'refund_total_fils' => (int) ($weeklyReturnsByDate->get($date)->total_fils ?? 0),
                ];
            })
            ->values();

        $weeklyMaxSalesFils = max(1, $weeklySalesTrend->max('sales_total_fils'));

        $inventoryBalancesQuery = InventoryMovement::query()
            ->select(
                'branch_id',
                'book_id',
                DB::raw('SUM(quantity_change) as balance')
            );

        if ($isStaff) {
            $inventoryBalancesQuery->where('branch_id', $staffBranchId);
        }

        $inventoryBalances = $inventoryBalancesQuery
            ->groupBy('branch_id', 'book_id')
            ->get()
            ->keyBy(fn ($row) => $row->branch_id.':'.$row->book_id);

        $reorderLevelsQuery = ReorderLevel::with(['branch', 'book']);

        if ($isStaff) {
            $reorderLevelsQuery->where('branch_id', $staffBranchId);
        }

        $lowStockAlerts = $reorderLevelsQuery
            ->get()
            ->map(function ($level) use ($inventoryBalances) {
                $key = $level->branch_id.':'.$level->book_id;
                $balance = (int) ($inventoryBalances->get($key)->balance ?? 0);

                $level->setAttribute('current_quantity', $balance);

                return $level;
            })
            ->filter(fn ($level) => $level->book
                && $level->book->is_active
                && $level->current_quantity <= $level->minimum_quantity)
            ->sortBy('current_quantity')
            ->values();

        $metrics = [
            'sales_count_today' => $salesCountToday,
            'sales_total_today_fils' => $salesTotalTodayFils,
            'refund_total_today_fils' => $refundTotalTodayFils,
            'net_total_today_fils' => $salesTotalTodayFils - $refundTotalTodayFils,
            'active_books' => Book::where('is_active', true)->count(),
            'branches' => $isStaff ? 1 : Branch::count(),
            'open_purchase_orders' => $isStaff
                ? 0
                : PurchaseOrder::whereIn('status', ['draft', 'approved'])->count(),
            'low_stock_count' => $lowStockAlerts->count(),
        ];

        $overduePurchaseOrdersQuery = PurchaseOrder::query()
            ->where('status', PurchaseOrder::STATUS_APPROVED)
            ->whereNotNull('expected_at')
            ->whereDate('expected_at', '<', $today);

        $overduePurchaseOrders = $isStaff
            ? collect()
            : (clone $overduePurchaseOrdersQuery)
                ->with(['supplier', 'branch'])
                ->orderBy('expected_at')
                ->limit(5)
                ->get();

        $metrics['overdue_purchase_orders'] = $isStaff
            ? 0
            : (clone $overduePurchaseOrdersQuery)->count();

        $upcomingPurchaseOrdersQuery = PurchaseOrder::query()
            ->where('status', PurchaseOrder::STATUS_APPROVED)
            ->whereNotNull('expected_at')
            ->whereDate('expected_at', '>=', $today)
            ->whereDate('expected_at', '<=', $nextWeek);

        $upcomingPurchaseOrders = $isStaff
            ? collect()
            : (clone $upcomingPurchaseOrdersQuery)
                ->with(['supplier', 'branch'])
                ->orderBy('expected_at')
                ->limit(5)
                ->get();

        $metrics['upcoming_purchase_orders'] = $isStaff
            ? 0
            : (clone $upcomingPurchaseOrdersQuery)->count();

        $recentSalesQuery = Sale::with('branch')->latest('sold_at');

        if ($isStaff) {
            $recentSalesQuery->where('branch_id', $staffBranchId);
        }

        $recentSales = $recentSalesQuery
            ->limit(8)
            ->get();

        $recentReturnsQuery = SalesReturn::with('sale')->latest('returned_at');

        if ($isStaff) {
            $recentReturnsQuery->where('branch_id', $staffBranchId);
        }

        $recentReturns = $recentReturnsQuery
            ->limit(5)
            ->get();

        $recentPurchaseOrders = $isStaff
            ? collect()
            : PurchaseOrder::with(['supplier', 'branch'])
                ->latest('ordered_at')
                ->limit(5)
                ->get();

        return view('dashboard.index', compact(
            'metrics',
            'salesByPaymentMethod',
            'weeklySalesTrend',
            'weeklyMaxSalesFils',
            'recentSales',
            'recentReturns',
            'recentPurchaseOrders',
            'overduePurchaseOrders',
            'upcomingPurchaseOrders',
            'lowStockAlerts',
            'today'
        ));
    }
}
