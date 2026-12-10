<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SalesReturn;
use App\Models\Branch;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportExportController extends Controller
{
    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'payment_method' => ['nullable', 'in:cash,card,transfer'],
        ]);

        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $branchId = $filters['branch_id'] ?? null;
        $paymentMethod = $filters['payment_method'] ?? null;

        $user = $request->user();

        if ($user->role === 'staff') {
            abort_if(! $user->branch_id, 403, 'لم يتم ربط حسابك بفرع.');
            abort_if(
                $branchId !== null && (int) $branchId !== (int) $user->branch_id,
                403,
                'لا يمكنك تصدير تقرير مبيعات فرع آخر.'
            );

            $branch = Branch::query()
                ->where('is_active', true)
                ->findOrFail($user->branch_id);
            $branchId = (int) $branch->id;
        }

        $sales = Sale::query()
            ->with('branch')
            ->where('status', 'completed')
            ->when($from, fn ($query) => $query->whereDate('sold_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('sold_at', '<=', $to))
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->when($paymentMethod, fn ($query) => $query->where('payment_method', $paymentMethod))
            ->orderBy('sold_at')
            ->get();

        $returns = SalesReturn::query()
            ->with(['branch', 'sale'])
            ->when($from, fn ($query) => $query->whereDate('returned_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('returned_at', '<=', $to))
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->when($paymentMethod, fn ($query) => $query->whereHas('sale', fn ($saleQuery) => $saleQuery->where('payment_method', $paymentMethod)))
            ->orderBy('returned_at')
            ->get();

        $filename = 'sales-report'
            . ($from ? "-from-{$from}" : '')
            . ($to ? "-to-{$to}" : '')
            . '.xls';

        return response()->streamDownload(function () use ($sales, $returns): void {
            echo "\xEF\xBB\xBF";
            ?>
            <!DOCTYPE html>
            <html lang="ar" dir="rtl">
            <head>
                <meta charset="UTF-8">
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        direction: rtl;
                    }

                    table {
                        border-collapse: collapse;
                        width: 100%;
                        table-layout: auto;
                    }

                    th, td {
                        border: 1px solid #b8c4d6;
                        padding: 8px 12px;
                        text-align: right;
                        white-space: nowrap;
                    }

                    th {
                        background-color: #e8eef7;
                        font-weight: bold;
                    }

                    .amount {
                        text-align: left;
                    }
                </style>
            </head>
            <body>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 100px;">النوع</th>
                            <th style="width: 220px;">الرقم</th>
                            <th style="width: 220px;">رقم البيع الأصلي</th>
                            <th style="width: 150px;">الفرع</th>
                            <th style="width: 180px;">التاريخ</th>
                            <th style="width: 130px;">طريقة الدفع</th>
                            <th style="width: 160px;">قبل الخصم (د.أ)</th>
                            <th style="width: 140px;">الخصم (د.أ)</th>
                            <th style="width: 150px;">الاسترداد (د.أ)</th>
                            <th style="width: 140px;">الصافي (د.أ)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sales as $sale): ?>
                            <tr>
                                <td>بيع</td>
                                <td><?= e($sale->sale_number) ?></td>
                                <td></td>
                                <td><?= e($sale->branch?->name ?? '') ?></td>
                                <td><?= e(date('Y-m-d H:i', strtotime($sale->sold_at))) ?></td>
                                <td><?= e($sale->payment_method) ?></td>
                                <td class="amount"><?= e($this->formatAmount($sale->subtotal_fils)) ?></td>
                                <td class="amount"><?= e($this->formatAmount($sale->discount_fils)) ?></td>
                                <td class="amount"><?= e($this->formatAmount(0)) ?></td>
                                <td class="amount"><?= e($this->formatAmount($sale->total_fils)) ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <?php foreach ($returns as $return): ?>
                            <tr>
                                <td>مرتجع</td>
                                <td><?= e($return->return_number) ?></td>
                                <td><?= e($return->sale?->sale_number ?? '') ?></td>
                                <td><?= e($return->branch?->name ?? '') ?></td>
                                <td><?= e(date('Y-m-d H:i', strtotime($return->returned_at))) ?></td>
                                <td></td>
                                <td class="amount"><?= e($this->formatAmount(0)) ?></td>
                                <td class="amount"><?= e($this->formatAmount(0)) ?></td>
                                <td class="amount"><?= e($this->formatAmount($return->refund_total_fils)) ?></td>
                                <td class="amount"><?= e($this->formatAmount(-$return->refund_total_fils)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </body>
            </html>
            <?php
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    private function formatAmount(?int $fils): string
    {
        return number_format(($fils ?? 0) / 1000, 3, '.', '');
    }
}
