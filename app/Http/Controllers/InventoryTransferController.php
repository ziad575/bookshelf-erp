<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Branch;
use App\Models\InventoryMovement;
use DateTimeImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryTransferController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $transferQuery = $this->buildTransferQuery($filters);

        $branches = Branch::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $books = Book::query()
            ->orderBy('title')
            ->get(['id', 'title', 'isbn']);

        $totalTransfers = (clone $transferQuery)->count();
        $totalCopies = abs((int) (clone $transferQuery)->sum('quantity_change'));

        $transfers = $transferQuery
            ->with($this->transferRelationships())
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

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $transfers = $this->buildTransferQuery($filters)
            ->with($this->transferRelationships())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->lazy(500);

        return response()->streamDownload(function () use ($transfers): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('تعذر إنشاء ملف التصدير.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, [
                    'التاريخ والوقت',
                    'الفرع المصدر',
                    'الفرع المستقبِل',
                    'الكتاب',
                    'ISBN',
                    'الكمية',
                    'المستخدم',
                    'سبب النقل',
                ], ',', '"', '');

                foreach ($transfers as $transfer) {
                    fputcsv($output, [
                        $transfer->created_at->format('Y-m-d H:i'),
                        $this->safeCsvText($transfer->branch?->name),
                        $this->safeCsvText($transfer->transferDestination?->branch?->name),
                        $this->safeCsvText($transfer->book?->title),
                        $this->safeCsvText($transfer->book?->isbn),
                        abs((int) $transfer->quantity_change),
                        $this->safeCsvText($transfer->createdBy?->name),
                        $this->safeCsvText($transfer->note),
                    ], ',', '"', '');
                }
            } finally {
                fclose($output);
            }
        }, 'inventory-transfers-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{
     *     from_branch_id?: int|string|null,
     *     to_branch_id?: int|string|null,
     *     book_id?: int|string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * }
     */
    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'from_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'to_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'book_id' => ['nullable', 'integer', 'exists:books,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        if (isset($filters['date_from'], $filters['date_to'])) {
            $dateFrom = new DateTimeImmutable($filters['date_from']);
            $dateTo = new DateTimeImmutable($filters['date_to']);

            if ($dateTo < $dateFrom) {
                throw ValidationException::withMessages([
                    'date_to' => 'يجب أن يكون تاريخ النهاية مساويًا لتاريخ البداية أو بعده.',
                ]);
            }
        }

        return $filters;
    }

    /**
     * @param array{
     *     from_branch_id?: int|string|null,
     *     to_branch_id?: int|string|null,
     *     book_id?: int|string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * } $filters
     */
    private function buildTransferQuery(array $filters): Builder
    {
        return InventoryMovement::query()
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
    }

    /**
     * @return array<string, string>
     */
    private function transferRelationships(): array
    {
        return [
            'branch:id,name',
            'book:id,title,isbn',
            'createdBy:id,name',
            'transferDestination.branch:id,name',
        ];
    }

    private function safeCsvText(?string $value): string
    {
        $value ??= '';

        if (
            preg_match('/^\s*[=+\-@]/u', $value) === 1
            || preg_match('/^0\d+$/', $value) === 1
        ) {
            return "'".$value;
        }

        return $value;
    }
}
