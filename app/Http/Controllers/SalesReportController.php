<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalesReportController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'payment_method' => ['nullable', 'in:cash,card,transfer'],
        ]);

        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $branchId = $validated['branch_id'] ?? null;

        if (! $isAdmin) {
            abort_if(! $user->branch_id, 403, 'لم يتم ربط حسابك بفرع.');
            abort_if(
                $branchId !== null && (int) $branchId !== (int) $user->branch_id,
                403,
                'لا يمكنك عرض تقرير مبيعات فرع آخر.'
            );

            $branch = Branch::query()
                ->where('is_active', true)
                ->findOrFail($user->branch_id);
            $branchId = (int) $branch->id;
            $branches = collect([$branch]);
        } else {
            $branches = Branch::query()->orderBy('name')->get();
        }

        $from = $validated['from'] ?? now()->toDateString();
        $to = $validated['to'] ?? now()->toDateString();
        $paymentMethod = $validated['payment_method'] ?? '';

        $salesQuery = Sale::query()
            ->where('status', 'completed')
            ->whereDate('sold_at', '>=', $from)
            ->whereDate('sold_at', '<=', $to)
            ->when($paymentMethod !== '', fn ($query) => $query->where('payment_method', $paymentMethod));

        if ($branchId !== null) {
            $salesQuery->where('branch_id', $branchId);
        }

        $salesTotalFils = (clone $salesQuery)->sum('total_fils');
        $discountTotalFils = (clone $salesQuery)->sum('discount_fils');

        $returnsQuery = DB::table('sales_returns')
            ->whereDate('returned_at', '>=', $from)
            ->whereDate('returned_at', '<=', $to);

        if ($branchId !== null) {
            $returnsQuery->where('branch_id', $branchId);
        }

        if ($paymentMethod !== '') {
            $returnsQuery->whereIn('sale_id', Sale::query()
                ->select('id')
                ->where('payment_method', $paymentMethod));
        }

        $refundTotalFils = (clone $returnsQuery)->sum('refund_total_fils');

        $summary = [
            'count' => (clone $salesQuery)->count(),
            'sales_total_fils' => $salesTotalFils,
            'discount_total_fils' => $discountTotalFils,
            'refund_total_fils' => $refundTotalFils,
            'net_total_fils' => $salesTotalFils - $refundTotalFils,
        ];

        $sales = (clone $salesQuery)
            ->with('branch')
            ->latest('sold_at')
            ->paginate(15)
            ->withQueryString();

        $topBooks = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('books', 'books.id', '=', 'sale_items.book_id')
            ->where('sales.status', 'completed')
            ->whereDate('sales.sold_at', '>=', $from)
            ->whereDate('sales.sold_at', '<=', $to)
            ->when($paymentMethod !== '', fn ($query) => $query->where('sales.payment_method', $paymentMethod))
            ->when(
                $branchId !== null,
                fn ($query) => $query->where('sales.branch_id', $branchId)
            )
            ->select(
                'books.id',
                'books.title',
                'books.isbn',
                DB::raw('SUM(sale_items.quantity) as units_sold'),
                DB::raw('SUM(sale_items.line_total_fils) as gross_items_fils')
            )
            ->groupBy('books.id', 'books.title', 'books.isbn')
            ->orderByDesc('units_sold')
            ->limit(10)
            ->get();

        $returnedBooks = DB::table('sales_return_items')
            ->join('sales_returns', 'sales_returns.id', '=', 'sales_return_items.sales_return_id')
            ->join('sale_items', 'sale_items.id', '=', 'sales_return_items.sale_item_id')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')
            ->whereDate('sales.sold_at', '>=', $from)
            ->whereDate('sales.sold_at', '<=', $to)
            ->whereDate('sales_returns.returned_at', '>=', $from)
            ->whereDate('sales_returns.returned_at', '<=', $to)
            ->when($paymentMethod !== '', fn ($query) => $query->where('sales.payment_method', $paymentMethod))
            ->when(
                $branchId !== null,
                fn ($query) => $query->where('sales_returns.branch_id', $branchId)
            )
            ->select(
                'sale_items.book_id',
                DB::raw('SUM(sales_return_items.quantity) as units_returned'),
                DB::raw('SUM(sales_return_items.line_refund_fils) as refunds_fils')
            )
            ->groupBy('sale_items.book_id')
            ->get()
            ->keyBy('book_id');

        $topBooks->each(function ($book) use ($returnedBooks) {
            $returned = $returnedBooks->get($book->id);

            $book->units_returned = (int) ($returned->units_returned ?? 0);
            $book->units_net = (int) $book->units_sold - $book->units_returned;
            $book->refunds_fils = (int) ($returned->refunds_fils ?? 0);
        });

        $selectedBranch = $branchId ?? '';
        $selectedPayment = $paymentMethod;

        return view('reports.sales', compact(
            'from',
            'to',
            'branches',
            'selectedBranch',
            'selectedPayment',
            'summary',
            'sales',
            'topBooks'
        ));
    }
}
