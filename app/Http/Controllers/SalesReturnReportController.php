<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\SalesReturn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReturnReportController extends Controller
{
    public function index(Request $request): View
    {
        [$filters, $branchId, $branches] = $this->prepareFilters($request);
        $query = $this->filteredReturns($filters, $branchId);

        $returns = (clone $query)
            ->with(['sale', 'branch', 'creator', 'items.saleItem.book'])
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('reports.sales-returns', [
            'returns' => $returns,
            'branches' => $branches,
            'filters' => $filters,
            'totalReturns' => (clone $query)->count(),
            'totalRefundFils' => (int) (clone $query)->sum('refund_total_fils'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$filters, $branchId] = $this->prepareFilters($request);
        $returns = $this->filteredReturns($filters, $branchId)
            ->with(['sale', 'branch', 'creator', 'items.saleItem.book'])
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->lazy(300);

        return response()->streamDownload(function () use ($returns): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('تعذر إنشاء ملف التصدير.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, [
                    'رقم المرتجع',
                    'رقم البيع',
                    'الفرع',
                    'تاريخ الإرجاع',
                    'الكتب والكميات',
                    'السبب',
                    'قيمة الاسترداد (د.أ)',
                    'المستخدم',
                ], ',', '"', '');

                foreach ($returns as $salesReturn) {
                    $items = $salesReturn->items
                        ->map(fn ($item) => ($item->saleItem?->book?->title ?? 'كتاب')
                            .' × '.(int) $item->quantity)
                        ->implode('، ');

                    fputcsv($output, [
                        $this->safeCsvText($salesReturn->return_number),
                        $this->safeCsvText($salesReturn->sale?->sale_number),
                        $this->safeCsvText($salesReturn->branch?->name),
                        $salesReturn->returned_at->format('Y-m-d H:i'),
                        $this->safeCsvText($items),
                        $this->safeCsvText($salesReturn->reason),
                        number_format($salesReturn->refund_total_fils / 1000, 3, '.', ''),
                        $this->safeCsvText($salesReturn->creator?->name),
                    ], ',', '"', '');
                }
            } finally {
                fclose($output);
            }
        }, 'sales-returns-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** @return array{array<string, mixed>, int|null, \Illuminate\Support\Collection} */
    private function prepareFilters(Request $request): array
    {
        $filters = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:150'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ])->validate();

        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;

        if ($from && $to && $to < $from) {
            throw ValidationException::withMessages([
                'to' => 'يجب أن يكون تاريخ النهاية بعد تاريخ البداية أو مساويًا له.',
            ]);
        }

        $filters['search'] = trim($filters['search'] ?? '');
        $user = $request->user();

        if ($user->role === 'staff') {
            abort_if(! $user->branch_id, 403, 'لم يتم ربط حسابك بفرع.');
            abort_if(
                isset($filters['branch_id'])
                    && (int) $filters['branch_id'] !== (int) $user->branch_id,
                403,
                'لا يمكنك عرض مرتجعات فرع آخر.'
            );

            return [$filters, (int) $user->branch_id, collect()];
        }

        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();
        $branchId = isset($filters['branch_id']) ? (int) $filters['branch_id'] : null;

        return [$filters, $branchId, $branches];
    }

    private function filteredReturns(array $filters, ?int $branchId): Builder
    {
        return SalesReturn::query()
            ->when($branchId !== null, fn (Builder $query) => $query->where('branch_id', $branchId))
            ->when(($filters['search'] ?? '') !== '', function (Builder $query) use ($filters) {
                $search = $filters['search'];

                $query->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery
                        ->where('return_number', 'like', "%{$search}%")
                        ->orWhereHas('sale', fn (Builder $saleQuery) => $saleQuery
                            ->where('sale_number', 'like', "%{$search}%"))
                        ->orWhereHas('items.saleItem.book', fn (Builder $bookQuery) => $bookQuery
                            ->where('title', 'like', "%{$search}%")
                            ->orWhere('isbn', 'like', "%{$search}%"))
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('creator', fn (Builder $creatorQuery) => $creatorQuery
                            ->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('branch', fn (Builder $branchQuery) => $branchQuery
                            ->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(! empty($filters['from']), fn (Builder $query) =>
                $query->whereDate('returned_at', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn (Builder $query) =>
                $query->whereDate('returned_at', '<=', $filters['to']));
    }

    private function safeCsvText(?string $value): string
    {
        $value ??= '';

        if (preg_match('/^\s*[=+\-@]/u', $value) === 1 || preg_match('/^0\d+$/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
