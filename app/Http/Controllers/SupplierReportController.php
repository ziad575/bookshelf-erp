<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $orders = $this->filteredOrders($filters)
            ->with(['supplier', 'items'])
            ->orderByDesc('ordered_at')
            ->orderByDesc('id')
            ->get();

        $supplierReports = $this->summarizeBySupplier($orders);

        return view('reports.suppliers', [
            'supplierReports' => $supplierReports,
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'filters' => $filters,
            'totalSuppliers' => $supplierReports->count(),
            'totalOrders' => $orders->count(),
            'totalAmountFils' => $supplierReports->sum('total_amount_fils'),
            'branches' => Branch::query()->orderBy('name')->get(),
            ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $orders = $this->filteredOrders($filters)
            ->with(['supplier', 'items'])
            ->orderByDesc('ordered_at')
            ->orderByDesc('id')
            ->get();

        $supplierReports = $this->summarizeBySupplier($orders);
        $filename = 'suppliers-report-' . now()->format('Y-m-d') . '.xls';

        return response()->streamDownload(function () use ($supplierReports): void {
            $escape = static fn ($value) => htmlspecialchars(
                (string) ($value ?? ''),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            );

            echo '<!DOCTYPE html>';
            echo '<html lang="ar" dir="rtl"><head>';
            echo '<meta charset="UTF-8">';
            echo '<style>
                body { font-family: Arial, Tahoma, sans-serif; direction: rtl; }
                table { border-collapse: collapse; width: 100%; }
                th, td {
                    border: 1px solid #b8c7dc;
                    padding: 8px 10px;
                    text-align: right;
                    white-space: nowrap;
                }
                th { background: #eaf0f8; font-weight: bold; }
                .supplier { width: 220px; }
                .count { width: 110px; text-align: center; }
                .amount { width: 160px; }
                .date { width: 150px; }
            </style></head><body>';

            echo '<table><thead><tr>';
            echo '<th class="supplier">المورد</th>';
            echo '<th class="count">عدد الطلبات</th>';
            echo '<th class="count">مسودة</th>';
            echo '<th class="count">معتمد</th>';
            echo '<th class="count">مستلم</th>';
            echo '<th class="count">مغلق</th>';
            echo '<th class="count">ملغى</th>';
            echo '<th class="amount">إجمالي المشتريات (د.أ)</th>';
            echo '<th class="date">آخر طلب شراء</th>';
            echo '</tr></thead><tbody>';

            foreach ($supplierReports as $row) {
                echo '<tr>';
                echo '<td class="supplier">' . $escape($row->supplier->name) . '</td>';
                echo '<td class="count">' . $row->order_count . '</td>';
                echo '<td class="count">' . $row->draft_count . '</td>';
                echo '<td class="count">' . $row->approved_count . '</td>';
                echo '<td class="count">' . $row->received_count . '</td>';
                echo '<td class="count">' . $row->closed_count . '</td>';
                echo '<td class="count">' . $row->cancelled_count . '</td>';
                echo '<td class="amount">' .
                    number_format($row->total_amount_fils / 1000, 3, '.', '') .
                    '</td>';
                echo '<td class="date">' .
                    $escape($row->last_order_at?->format('Y-m-d')) .
                    '</td>';
                echo '</tr>';
            }

            echo '</tbody></table></body></html>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $orders = $this->filteredOrders($filters)
            ->with(['supplier', 'items'])
            ->orderByDesc('ordered_at')
            ->orderByDesc('id')
            ->get();

        $supplierReports = $this->summarizeBySupplier($orders);
        $safeText = static function ($value): string {
            $text = (string) ($value ?? '');

            if (preg_match('/^\s*[=+\-@]/u', $text) === 1
                || preg_match('/^0\d+$/', $text) === 1) {
                return "'".$text;
            }

            return $text;
        };

        return response()->streamDownload(function () use ($supplierReports, $safeText): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('تعذر إنشاء ملف التصدير.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, [
                    'المورد',
                    'عدد الطلبات',
                    'مسودة',
                    'معتمد',
                    'مستلم',
                    'مغلق',
                    'ملغى',
                    'إجمالي المشتريات (د.أ)',
                    'آخر طلب شراء',
                ], ',', '"', '');

                foreach ($supplierReports as $row) {
                    fputcsv($output, [
                        $safeText($row->supplier->name),
                        $row->order_count,
                        $row->draft_count,
                        $row->approved_count,
                        $row->received_count,
                        $row->closed_count,
                        $row->cancelled_count,
                        number_format($row->total_amount_fils / 1000, 3, '.', ''),
                        $row->last_order_at?->format('Y-m-d') ?? '',
                    ], ',', '"', '');
                }
            } finally {
                fclose($output);
            }
        }, 'suppliers-report-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $filters = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:150'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'status' => ['nullable', 'in:draft,approved,received,closed,cancelled'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'expected_from' => ['nullable', 'date'],
            'expected_to' => ['nullable', 'date'],
        ])->validate();

        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;

        if ($from && $to && $to < $from) {
            throw ValidationException::withMessages([
                'to' => 'يجب أن يكون تاريخ النهاية بعد تاريخ البداية أو مساويًا له.',
            ]);
        }

        $expectedFrom = $filters['expected_from'] ?? null;
        $expectedTo = $filters['expected_to'] ?? null;

        if ($expectedFrom && $expectedTo && $expectedTo < $expectedFrom) {
            throw ValidationException::withMessages([
                'expected_to' => 'يجب أن يكون تاريخ الوصول إلى بعد تاريخ الوصول من أو مساويًا له.',
            ]);
        }

        $filters['search'] = trim($filters['search'] ?? '');

        return $filters;
    }

    private function filteredOrders(array $filters): Builder
    {
        return PurchaseOrder::query()
            ->when(($filters['search'] ?? '') !== '', function (Builder $query) use ($filters) {
                $search = $filters['search'];

                $query->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery
                        ->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', function (Builder $supplierQuery) use ($search) {
                            $supplierQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('items.book', function (Builder $bookQuery) use ($search) {
                            $bookQuery
                                ->where('title', 'like', "%{$search}%")
                                ->orWhere('isbn', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                ! empty($filters['supplier_id']),
                fn (Builder $query) => $query->where('supplier_id', $filters['supplier_id'])
            )
            ->when(
                ! empty($filters['branch_id']),
                fn (Builder $query) => $query->where('branch_id', $filters['branch_id'])
            )
            ->when(
                ! empty($filters['status']),
                fn (Builder $query) => $query->where('status', $filters['status'])
            )
            ->when(
                ! empty($filters['from']),
                fn (Builder $query) => $query->whereDate('ordered_at', '>=', $filters['from'])
            )
            ->when(
                ! empty($filters['to']),
                fn (Builder $query) => $query->whereDate('ordered_at', '<=', $filters['to'])
            )
            ->when(
                ! empty($filters['expected_from']),
                fn (Builder $query) => $query->whereDate('expected_at', '>=', $filters['expected_from'])
            )
            ->when(
                ! empty($filters['expected_to']),
                fn (Builder $query) => $query->whereDate('expected_at', '<=', $filters['expected_to'])
            );
    }

    private function summarizeBySupplier(Collection $orders): Collection
    {
        return $orders
            ->groupBy('supplier_id')
            ->map(function (Collection $supplierOrders) {
                $firstOrder = $supplierOrders->first();

                $totalAmountFils = $supplierOrders
                    ->reject(fn (PurchaseOrder $order) =>
                        $order->status === PurchaseOrder::STATUS_CANCELLED
                    )
                    ->sum(
                        fn (PurchaseOrder $order) => $order->items->sum(
                            fn ($item) => (int) $item->quantity_ordered
                                * (int) $item->unit_cost_fils
                        )
                    );

                return (object) [
                    'supplier' => $firstOrder->supplier,
                    'order_count' => $supplierOrders->count(),
                    'draft_count' => $supplierOrders->where('status', 'draft')->count(),
                    'approved_count' => $supplierOrders->where('status', 'approved')->count(),
                    'received_count' => $supplierOrders->where('status', 'received')->count(),
                    'closed_count' => $supplierOrders->where('status', 'closed')->count(),
                    'cancelled_count' => $supplierOrders->where('status', 'cancelled')->count(),
                    'total_amount_fils' => $totalAmountFils,
                    'last_order_at' => $supplierOrders->max('ordered_at'),
                ];
            })
            ->sortBy(
                fn ($row) => mb_strtolower($row->supplier->name)
            )
            ->values();
    }
}
