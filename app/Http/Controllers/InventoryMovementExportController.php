<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\InventoryMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryMovementExportController extends Controller
{
    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'movement_search' => ['nullable', 'string', 'max:150'],
            'movement_book_id' => ['nullable', 'integer', 'exists:books,id'],
            'movement_type' => ['nullable', 'in:opening,purchase_receipt,sale,return,adjustment,transfer_out,transfer_in'],
            'movement_from_date' => ['nullable', 'date'],
            'movement_to_date' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        $isStaff = $user->role === 'staff';

        if ($isStaff) {
            abort_if(! $user->branch_id, 403, 'لم يتم ربط حسابك بفرع.');

            if (
                isset($filters['branch_id'])
                && (int) $filters['branch_id'] !== (int) $user->branch_id
            ) {
                abort(403, 'لا يمكنك تصدير حركات فرع آخر.');
            }

            $branch = Branch::query()
                ->where('is_active', true)
                ->findOrFail($user->branch_id);
        } else {
            $branches = Branch::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            $branch = $branches->firstWhere('id', (int) ($filters['branch_id'] ?? 0))
                ?? $branches->first();

            abort_if(! $branch, 404, 'لا توجد فروع نشطة.');
        }

        $movements = $this->movementQuery($filters, (int) $branch->id)
            ->with(['book:id,title,isbn', 'createdBy:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->lazy(500);

        $movementLabels = [
            InventoryMovement::TYPE_OPENING => 'رصيد افتتاحي',
            InventoryMovement::TYPE_RECEIPT => 'استلام توريد',
            InventoryMovement::TYPE_SALE => 'بيع',
            InventoryMovement::TYPE_RETURN => 'إرجاع',
            InventoryMovement::TYPE_ADJUSTMENT => 'تسوية مخزون',
            InventoryMovement::TYPE_TRANSFER_OUT => 'نقل إلى فرع آخر',
            InventoryMovement::TYPE_TRANSFER_IN => 'استلام من فرع آخر',
        ];

        return response()->streamDownload(function () use (
            $movements,
            $movementLabels,
            $branch
        ): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('تعذر إنشاء ملف التصدير.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, [
                    'التاريخ والوقت',
                    'الفرع',
                    'الكتاب',
                    'ISBN',
                    'نوع الحركة',
                    'التغيير بالنسخ',
                    'السبب',
                    'المستخدم',
                ], ',', '"', '');

                foreach ($movements as $movement) {
                    fputcsv($output, [
                        $movement->created_at->format('Y-m-d H:i'),
                        $this->safeCsvText($branch->name),
                        $this->safeCsvText($movement->book?->title),
                        $this->safeCsvText($movement->book?->isbn),
                        $this->safeCsvText($movementLabels[$movement->movement_type] ?? $movement->movement_type),
                        (int) $movement->quantity_change,
                        $this->safeCsvText($movement->note),
                        $this->safeCsvText($movement->createdBy?->name),
                    ], ',', '"', '');
                }
            } finally {
                fclose($output);
            }
        }, 'inventory-movements-'.$branch->id.'-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param array{
     *     movement_search?: string|null,
     *     movement_book_id?: int|string|null,
     *     movement_type?: string|null,
     *     movement_from_date?: string|null,
     *     movement_to_date?: string|null
     * } $filters
     */
    private function movementQuery(array $filters, int $branchId): Builder
    {
        return InventoryMovement::query()
            ->where('branch_id', $branchId)
            ->when(! empty($filters['movement_search']), function (Builder $query) use ($filters) {
                $search = trim($filters['movement_search']);

                $query->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery
                        ->where('note', 'like', "%{$search}%")
                        ->orWhereHas('book', function (Builder $bookQuery) use ($search) {
                            $bookQuery
                                ->where('title', 'like', "%{$search}%")
                                ->orWhere('isbn', 'like', "%{$search}%");
                        });

                    if (ctype_digit($search)) {
                        $searchQuery->orWhere('reference_id', (int) $search);
                    }
                });
            })
            ->when(isset($filters['movement_book_id']), fn (Builder $query) => $query->where('book_id', $filters['movement_book_id']))
            ->when(isset($filters['movement_type']), fn (Builder $query) => $query->where('movement_type', $filters['movement_type']))
            ->when(isset($filters['movement_from_date']), fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['movement_from_date']))
            ->when(isset($filters['movement_to_date']), fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['movement_to_date']));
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
