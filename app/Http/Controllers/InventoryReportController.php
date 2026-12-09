<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Branch;
use App\Models\InventoryMovement;
use App\Models\ReorderLevel;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';

        $branches = $isAdmin
            ? Branch::query()->orderBy('name')->get()
            : collect();

        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'search' => ['nullable', 'string', 'max:150'],
            'low_stock_only' => ['nullable', 'boolean'],
        ]);

        $search = trim($filters['search'] ?? '');
        $lowStockOnly = $request->boolean('low_stock_only');

        if ($isAdmin) {
            $branchId = $filters['branch_id']
                ?? $branches->first()?->id;

            abort_if(! $branchId, 404, 'لا توجد فروع مسجلة.');
        } else {
            abort_if(! $user->branch_id, 403, 'لم يتم ربط حسابك بفرع.');

            $branchId = $user->branch_id;
        }

        $branch = Branch::findOrFail($branchId);

        $quantities = InventoryMovement::query()
            ->where('branch_id', $branchId)
            ->selectRaw('book_id, COALESCE(SUM(quantity_change), 0) as quantity')
            ->groupBy('book_id')
            ->pluck('quantity', 'book_id');

        $reorderLevels = ReorderLevel::query()
            ->where('branch_id', $branchId)
            ->pluck('minimum_quantity', 'book_id');

        $books = Book::query()
            ->where(function ($query) use ($quantities) {
                $query->where('is_active', true)
                    ->orWhereIn('id', $quantities->keys());
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($bookQuery) use ($search) {
                    $bookQuery
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%");
                });
            })
            ->orderBy('title')
            ->get()
            ->map(function (Book $book) use ($quantities, $reorderLevels) {
                $quantity = (int) ($quantities[$book->id] ?? 0);
                $minimum = isset($reorderLevels[$book->id])
                    ? (int) $reorderLevels[$book->id]
                    : null;

                $isLowStock = $book->is_active && $minimum !== null && $quantity <= $minimum;

                $book->setAttribute('current_stock', $quantity);
                $book->setAttribute('minimum_quantity', $minimum);
                $book->setAttribute(
                    'stock_value_fils',
                    $quantity * (int) $book->cost_price_fils
                );
                $book->setAttribute('is_low_stock', $isLowStock);
                $book->setAttribute(
                    'suggested_order_quantity',
                    ! $book->is_active || $minimum === null
                        ? 0
                        : max($minimum - $quantity + 1, 0)
                );

                return $book;
            });

        if ($lowStockOnly) {
            $books = $books
                ->filter(fn (Book $book) => $book->is_low_stock)
                ->values();
        }

        return view('reports.inventory', [
            'branches' => $branches,
            'branch' => $branch,
            'books' => $books,
            'search' => $search,
            'lowStockOnly' => $lowStockOnly,
            'totalBooks' => $books->count(),
            'totalCopies' => $books->sum('current_stock'),
            'totalValueFils' => $books->sum('stock_value_fils'),
            'lowStockCount' => $books->where('is_low_stock', true)->count(),
            'isAdmin' => $isAdmin,
        ]);
    }
}
