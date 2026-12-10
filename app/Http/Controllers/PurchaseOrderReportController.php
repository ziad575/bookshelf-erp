<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseOrderReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredOrders($filters);

        $purchaseOrders = (clone $query)
            ->with(['supplier', 'branch', 'items.book', 'cancelledBy'])
            ->orderByDesc('ordered_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $ordersForSummary = (clone $query)
            ->with('items')
            ->get();

        $totalAmountFils = $ordersForSummary->sum(
            fn (PurchaseOrder $order) => $order->items->sum(
                fn ($item) => (int) $item->quantity_ordered
                    * (int) $item->unit_cost_fils
            )
        );

        return view('reports.purchase-orders', [
            'purchaseOrders' => $purchaseOrders,
            'branches' => Branch::query()->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'filters' => $filters,
            'totalOrders' => $ordersForSummary->count(),
            'totalAmountFils' => $totalAmountFils,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);

        $orders = $this->filteredOrders($filters)
            ->with(['supplier', 'branch', 'items', 'cancelledBy'])
            ->orderByDesc('ordered_at')
            ->orderByDesc('id')
            ->get();

        $filename = 'purchase-orders-' . now()->format('Y-m-d') . '.xls';

        return response()->streamDownload(function () use ($orders): void {
            $escape = static fn ($value) => htmlspecialchars(
                (string) ($value ?? ''),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            );

            $statusLabels = [
                'draft' => 'مسودة',
                'approved' => 'معتمد',
                'received' => 'مستلم',
                'closed' => 'مغلق',
                'cancelled' => 'ملغى',
            ];

            echo '<!DOCTYPE html>';
            echo '<html lang="ar" dir="rtl">';
            echo '<head>';
            echo '<meta charset="UTF-8">';
            echo '<style>
                body { font-family: Arial, Tahoma, sans-serif; direction: rtl; }
                table { border-collapse: collapse; width: 100%; }
                th, td {
                    border: 1px solid #b8c7dc;
                    padding: 8px 10px;
                    text-align: right;
                    vertical-align: middle;
                    white-space: nowrap;
                }
                th { background: #eaf0f8; font-weight: bold; }
                .order-number { width: 210px; }
                .supplier { width: 190px; }
                .branch { width: 120px; }
                .date { width: 150px; }
                .status { width: 100px; }
                .count { width: 100px; text-align: center; }
                .amount { width: 150px; text-align: right; }
            </style>';
            echo '</head><body>';
            echo '<table>';
            echo '<thead><tr>';
            echo '<th class="order-number">رقم الطلب</th>';
            echo '<th class="supplier">المورد</th>';
            echo '<th class="branch">الفرع</th>';
            echo '<th class="date">تاريخ الطلب</th>';
            echo '<th class="date">تاريخ الوصول المتوقع</th>';
            echo '<th class="date">تاريخ الإلغاء</th>';
            echo '<th class="supplier">أُلغي بواسطة</th>';
            echo '<th class="supplier">سبب الإلغاء</th>';
            echo '<th class="status">الحالة</th>';
            echo '<th class="count">عدد البنود</th>';
            echo '<th class="amount">الإجمالي (د.أ)</th>';
            echo '</tr></thead><tbody>';

            foreach ($orders as $order) {
                $totalFils = $order->items->sum(
                    fn ($item) => (int) $item->quantity_ordered
                        * (int) $item->unit_cost_fils
                );

                echo '<tr>';
                echo '<td class="order-number">' . $escape($order->order_number) . '</td>';
                echo '<td class="supplier">' . $escape($order->supplier->name) . '</td>';
                echo '<td class="branch">' . $escape($order->branch->name) . '</td>';
                echo '<td class="date">' . $escape($order->ordered_at?->format('Y-m-d')) . '</td>';
                echo '<td class="date">' . $escape($order->expected_at?->format('Y-m-d') ?? '—') . '</td>';
                echo '<td class="date">' . $escape($order->cancelled_at?->format('Y-m-d H:i') ?? '—') . '</td>';
                echo '<td class="supplier">' . $escape($order->cancelledBy?->name ?? '—') . '</td>';
                echo '<td class="supplier">' . $escape($order->cancellation_reason ?? '—') . '</td>';
                echo '<td class="status">' . $escape($statusLabels[$order->status] ?? $order->status) . '</td>';
                echo '<td class="count">' . $order->items->count() . '</td>';
                echo '<td class="amount">' . number_format($totalFils / 1000, 3, '.', '') . '</td>';
                echo '</tr>';
            }

            echo '</tbody></table>';
            echo '</body></html>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $orders = $this->filteredOrders($filters)
            ->with(['supplier', 'branch', 'items', 'cancelledBy'])
            ->orderByDesc('ordered_at')
            ->orderByDesc('id')
            ->get();

        $statusLabels = [
            'draft' => 'مسودة',
            'approved' => 'معتمد',
            'received' => 'مستلم',
            'closed' => 'مغلق',
            'cancelled' => 'ملغى',
        ];

        $safeText = static function ($value): string {
            $text = (string) ($value ?? '');

            if (preg_match('/^\s*[=+\-@]/u', $text) === 1
                || preg_match('/^0\d+$/', $text) === 1) {
                return "'".$text;
            }

            return $text;
        };

        return response()->streamDownload(function () use ($orders, $statusLabels, $safeText): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('تعذر إنشاء ملف التصدير.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, [
                    'رقم الطلب',
                    'المورد',
                    'الفرع',
                    'تاريخ الطلب',
                    'تاريخ الوصول المتوقع',
                    'تاريخ الإلغاء',
                    'أُلغي بواسطة',
                    'سبب الإلغاء',
                    'الحالة',
                    'عدد البنود',
                    'الإجمالي (د.أ)',
                ], ',', '"', '');

                foreach ($orders as $order) {
                    $totalFils = $order->items->sum(
                        fn ($item) => (int) $item->quantity_ordered
                            * (int) $item->unit_cost_fils
                    );

                    fputcsv($output, [
                        $safeText($order->order_number),
                        $safeText($order->supplier->name),
                        $safeText($order->branch->name),
                        $order->ordered_at?->format('Y-m-d') ?? '',
                        $order->expected_at?->format('Y-m-d') ?? '',
                        $order->cancelled_at?->format('Y-m-d H:i') ?? '',
                        $safeText($order->cancelledBy?->name),
                        $safeText($order->cancellation_reason),
                        $safeText($statusLabels[$order->status] ?? $order->status),
                        $order->items->count(),
                        number_format($totalFils / 1000, 3, '.', ''),
                    ], ',', '"', '');
                }
            } finally {
                fclose($output);
            }
        }, 'purchase-orders-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $validated = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:draft,approved,received,closed,cancelled'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'expected_from' => ['nullable', 'date'],
            'expected_to' => ['nullable', 'date'],
            'cancelled_from' => ['nullable', 'date'],
            'cancelled_to' => ['nullable', 'date'],
        ])->validate();

        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;

        if ($from && $to && $to < $from) {
            throw ValidationException::withMessages([
                'to' => 'يجب أن يكون تاريخ النهاية بعد تاريخ البداية أو مساويًا له.',
            ]);
        }

        $expectedFrom = $validated['expected_from'] ?? null;
        $expectedTo = $validated['expected_to'] ?? null;

        if ($expectedFrom && $expectedTo && $expectedTo < $expectedFrom) {
            throw ValidationException::withMessages([
                'expected_to' => 'يجب أن يكون تاريخ الوصول إلى بعد تاريخ الوصول من أو مساويًا له.',
            ]);
        }

        $cancelledFrom = $validated['cancelled_from'] ?? null;
        $cancelledTo = $validated['cancelled_to'] ?? null;

        if ($cancelledFrom && $cancelledTo && $cancelledTo < $cancelledFrom) {
            throw ValidationException::withMessages([
                'cancelled_to' => 'يجب أن يكون تاريخ الإلغاء إلى بعد تاريخ الإلغاء من أو مساويًا له.',
            ]);
        }

        $validated['search'] = trim($validated['search'] ?? '');

        return $validated;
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
                ! empty($filters['status']),
                fn (Builder $query) => $query->where('status', $filters['status'])
            )
            ->when(
                ! empty($filters['supplier_id']),
                fn (Builder $query) => $query->where('supplier_id', $filters['supplier_id'])
            )
            ->when(
                ! empty($filters['branch_id']),
                fn (Builder $query) => $query->where('branch_id', $filters['branch_id'])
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
            )
            ->when(
                ! empty($filters['cancelled_from']),
                fn (Builder $query) => $query->whereDate('cancelled_at', '>=', $filters['cancelled_from'])
            )
            ->when(
                ! empty($filters['cancelled_to']),
                fn (Builder $query) => $query->whereDate('cancelled_at', '<=', $filters['cancelled_to'])
            );
    }
}
