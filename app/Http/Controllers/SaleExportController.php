<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SaleExportController extends Controller
{
    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'payment_method' => ['nullable', 'in:cash,card,transfer'],
        ]);

        $user = $request->user();
        $branchId = null;

        if ($user->role === 'staff') {
            abort_if(! $user->branch_id, 403, 'حسابك غير مرتبط بفرع.');
            abort_if(
                isset($filters['branch_id'])
                    && (int) $filters['branch_id'] !== (int) $user->branch_id,
                403,
                'لا يمكنك تصدير مبيعات فرع آخر.'
            );

            $branchId = (int) $user->branch_id;
        } elseif (! empty($filters['branch_id'])) {
            $branchId = (int) $filters['branch_id'];
        }

        $search = trim($filters['search'] ?? '');
        $sales = Sale::query()
            ->with('branch')
            ->withCount('returns')
            ->withSum('returns as returned_total_fils', 'refund_total_fils')
            ->when($branchId !== null, fn (Builder $query) => $query->where('branch_id', $branchId))
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery
                        ->where('sale_number', 'like', "%{$search}%")
                        ->orWhereHas('items.book', function (Builder $bookQuery) use ($search) {
                            $bookQuery
                                ->where('title', 'like', "%{$search}%")
                                ->orWhere('isbn', 'like', "%{$search}%");
                        });
                });
            })
            ->when(! empty($filters['payment_method']), fn (Builder $query) =>
                $query->where('payment_method', $filters['payment_method']))
            ->when(! empty($filters['from_date']), fn (Builder $query) =>
                $query->whereDate('sold_at', '>=', $filters['from_date']))
            ->when(! empty($filters['to_date']), fn (Builder $query) =>
                $query->whereDate('sold_at', '<=', $filters['to_date']))
            ->orderByDesc('sold_at')
            ->orderByDesc('id')
            ->lazy(300);

        return response()->streamDownload(function () use ($sales): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('تعذر إنشاء ملف التصدير.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, [
                    'رقم البيع',
                    'الفرع',
                    'التاريخ والوقت',
                    'طريقة الدفع',
                    'قبل الخصم (د.أ)',
                    'الخصم (د.أ)',
                    'الإجمالي (د.أ)',
                    'عدد المرتجعات',
                    'الاستردادات (د.أ)',
                    'الصافي بعد الاستردادات (د.أ)',
                ], ',', '"', '');

                foreach ($sales as $sale) {
                    $refundFils = (int) ($sale->returned_total_fils ?? 0);
                    fputcsv($output, [
                        $this->safeCsvText($sale->sale_number),
                        $this->safeCsvText($sale->branch?->name),
                        $sale->sold_at->format('Y-m-d H:i'),
                        $this->paymentLabel($sale->payment_method),
                        number_format($sale->subtotal_fils / 1000, 3, '.', ''),
                        number_format($sale->discount_fils / 1000, 3, '.', ''),
                        number_format($sale->total_fils / 1000, 3, '.', ''),
                        (int) $sale->returns_count,
                        number_format($refundFils / 1000, 3, '.', ''),
                        number_format(((int) $sale->total_fils - $refundFils) / 1000, 3, '.', ''),
                    ], ',', '"', '');
                }
            } finally {
                fclose($output);
            }
        }, 'sales-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function paymentLabel(string $method): string
    {
        return match ($method) {
            'cash' => 'نقدًا',
            'card' => 'بطاقة',
            'transfer' => 'تحويل',
            default => $this->safeCsvText($method),
        };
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
