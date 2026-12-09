<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Branch;
use App\Models\InventoryMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class InventoryTransferController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'to_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'book_id' => ['nullable', 'integer', 'exists:books,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $branches = Branch::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $books = Book::query()
            ->orderBy('title')
            ->get(['id', 'title', 'isbn']);

        $transferQuery = InventoryMovement::query()
            ->where('movement_type', InventoryMovement::TYPE_TRANSFER_OUT)
            ->where('reference_type', 'branch_transfer')
            ->whereHas('transferDestination')
            ->when(isset($filters['from_branch_id']), function (Builder $query) use ($filters): void {
                $query->where('branch_id', $filters['from_branch_id']);
            })
            ->when(isset($filters['to_branch_id']), function (Builder $query) use ($filters): void {
                $query->whereHas('transferDestination', function (Builder $destinationQuery) use ($filters): void {
                    $destinationQuery->where('branch_id', $filters['to_branch_id']);
                });
            })
            ->when(isset($filters['book_id']), function (Builder $query) use ($filters): void {
                $query->where('book_id', $filters['book_id']);
            })
            ->when(isset($filters['date_from']), function (Builder $query) use ($filters): void {
                $query->whereDate('created_at', '>=', $filters['date_from']);
            })
            ->when(isset($filters['date_to']), function (Builder $query) use ($filters): void {
                $query->whereDate('created_at', '<=', $filters['date_to']);
            });

        $totalTransfers = (clone $transferQuery)->count();
        $totalCopies = abs((int) (clone $transferQuery)->sum('quantity_change'));

        $transfers = $transferQuery
            ->with([
                'branch:id,name',
                'book:id,title,isbn',
                'createdBy:id,name',
                'transferDestination.branch:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('inventory.transfers', [
            'branches' => $branches,
            'books' => $books,
            'filters' => $filters,
            'transfers' => $transfers,
            'totalTransfers' => $totalTransfers,
            'totalCopies' => $totalCopies,
        ]);
    }
}
