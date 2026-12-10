<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Branch;
use App\Models\InventoryMovement;
use App\Models\ReorderLevel;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryReportExportController extends Controller
{
    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'search' => ['nullable', 'string', 'max:150'],
            'low_stock_only' => ['nullable', 'boolean'],
        ]);

        $search = trim($filters['search'] ?? '');
        $lowStockOnly = $request->boolean('low_stock_only');

        if ($user->role === 'admin') {
            $branchId = $filters['branch_id']
                ?? Branch::query()->orderBy('name')->value('id');

            abort_if(! $branchId, 404, 'لا توجد فروع مسجلة.');
        } else {
            abort_if(! $user->branch_id, 403, 'لم يتم ربط حسابك بفرع.');
            abort_if(
                isset($filters['branch_id']) && (int) $filters['branch_id'] !== (int) $user->branch_id,
                403,
                'لا يمكنك تصدير مخزون فرع آخر.'
            );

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

                return [
                    'title' => $book->title,
                    'active' => $book->is_active,
                    'isbn' => $book->isbn,
                    'quantity' => $quantity,
                    'minimum' => $minimum,
                    'suggested' => ! $book->is_active || $minimum === null
                        ? null
                        : max($minimum - $quantity + 1, 0),
                    'cost' => (int) $book->cost_price_fils,
                    'value' => $quantity * (int) $book->cost_price_fils,
                    'low' => $book->is_active && $minimum !== null && $quantity <= $minimum,
                ];
            });

        if ($lowStockOnly) {
            $books = $books->filter(fn (array $book) => $book['low'])->values();
        }

        $safeText = static function ($value): string {
            $text = (string) ($value ?? '');

            if (preg_match('/^\s*[=+\-@]/u', $text) === 1
                || preg_match('/^0\d+$/', $text) === 1) {
                return "'".$text;
            }

            return $text;
        };

        return response()->streamDownload(function () use ($branch, $books, $safeText): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('تعذر إنشاء ملف التصدير.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, [
                    'الفرع',
                    'الكتاب',
                    'ISBN',
                    'الرصيد الحالي',
                    'حد إعادة الطلب',
                    'كمية الطلب المقترحة',
                    'تكلفة النسخة (د.أ)',
                    'قيمة الرصيد (د.أ)',
                    'الحالة',
                ], ',', '"', '');

                foreach ($books as $book) {
                    fputcsv($output, [
                        $safeText($branch->name),
                        $safeText($book['title'].($book['active'] ? '' : ' (موقوف)')),
                        $safeText($book['isbn']),
                        $book['quantity'],
                        $book['minimum'] === null ? 'غير محدد' : $book['minimum'],
                        $book['suggested'] === null ? '—' : $book['suggested'],
                        number_format($book['cost'] / 1000, 3, '.', ''),
                        number_format($book['value'] / 1000, 3, '.', ''),
                        ! $book['active']
                            ? 'إعادة الطلب متوقفة'
                            : ($book['low']
                                ? 'منخفض المخزون'
                                : ($book['minimum'] === null ? 'لم يحدد الحد' : 'جيد')),
                    ], ',', '"', '');
                }
            } finally {
                fclose($output);
            }
        }, 'inventory-report-'.$branch->id.'-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';

        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'search' => ['nullable', 'string', 'max:150'],
            'low_stock_only' => ['nullable', 'boolean'],
        ]);

        $search = trim($filters['search'] ?? '');
        $lowStockOnly = $request->boolean('low_stock_only');

        if ($isAdmin) {
            $branchId = $filters['branch_id']
                ?? Branch::query()->orderBy('name')->value('id');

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

                return [
                    'title' => $book->title,
                    'is_active' => $book->is_active,
                    'isbn' => $book->isbn ?: '—',
                    'quantity' => $quantity,
                    'minimum' => $minimum,
                    'suggested' => ! $book->is_active || $minimum === null
                        ? 0
                        : max($minimum - $quantity + 1, 0),
                    'cost' => (int) $book->cost_price_fils,
                    'value' => $quantity * (int) $book->cost_price_fils,
                    'low' => $book->is_active && $minimum !== null && $quantity <= $minimum,
                ];
            });

        if ($lowStockOnly) {
            $books = $books->filter(fn (array $book) => $book['low'])->values();
        }

        $totalBooks = $books->count();
        $totalCopies = $books->sum('quantity');
        $totalValueFils = $books->sum('value');
        $lowStockCount = $books->where('low', true)->count();

        $filename = 'inventory-report-'.$branch->id.'.xls';

        return response()->streamDownload(function () use (
            $branch,
            $books,
            $totalBooks,
            $totalCopies,
            $totalValueFils,
            $lowStockCount
        ): void {
            echo "\xEF\xBB\xBF";
            ?>
            <!DOCTYPE html>
            <html lang="ar" dir="rtl">
            <head>
                <meta charset="UTF-8">
                <style>
                    body {
                        font-family: Arial, Tahoma, sans-serif;
                        direction: rtl;
                    }

                    h2 {
                        text-align: right;
                    }

                    table {
                        width: 100%;
                        border-collapse: collapse;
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

                    .summary {
                        margin-bottom: 16px;
                    }

                    .amount {
                        text-align: left;
                    }

                    .text {
                        mso-number-format: "\@";
                    }

                    .low {
                        color: #b91c1c;
                        font-weight: bold;
                    }

                    .good {
                        color: #166534;
                    }
                </style>
            </head>
            <body>
                <h2>تقرير المخزون — <?= e($branch->name) ?></h2>

                <table class="summary">
                    <tbody>
                        <tr>
                            <th style="width: 180px;">عدد الكتب في التقرير</th>
                            <td><?= number_format($totalBooks) ?></td>
                            <th style="width: 180px;">إجمالي النسخ</th>
                            <td><?= number_format($totalCopies) ?></td>
                        </tr>
                        <tr>
                            <th>كتب عند حد إعادة الطلب أو أقل</th>
                            <td><?= number_format($lowStockCount) ?></td>
                            <th>قيمة المخزون بسعر التكلفة</th>
                            <td class="amount">
                                <?= number_format($totalValueFils / 1000, 3) ?> د.أ
                            </td>
                        </tr>
                    </tbody>
                </table>

                <table>
                    <thead>
                        <tr>
                            <th style="width: 240px;">الكتاب</th>
                            <th style="width: 170px;">ISBN</th>
                            <th style="width: 120px;">الرصيد الحالي</th>
                            <th style="width: 145px;">حد إعادة الطلب</th>
                            <th style="width: 170px;">كمية الطلب المقترحة</th>
                            <th style="width: 150px;">تكلفة النسخة (د.أ)</th>
                            <th style="width: 170px;">قيمة الرصيد (د.أ)</th>
                            <th style="width: 150px;">الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $book) { ?>
                            <tr>
                                <td><?= e($book['title']) ?><?= $book['is_active'] ? '' : ' (موقوف)' ?></td>
                                <td class="text"><?= e($book['isbn']) ?></td>
                                <td><?= number_format($book['quantity']) ?></td>
                                <td>
                                    <?= $book['minimum'] === null
                                        ? 'غير محدد'
                                        : number_format($book['minimum']) ?>
                                </td>
                                <td>
                                    <?= ! $book['is_active'] || $book['minimum'] === null
                                        ? '—'
                                        : number_format($book['suggested']) ?>
                                </td>
                                <td class="amount">
                                    <?= number_format($book['cost'] / 1000, 3) ?>
                                </td>
                                <td class="amount">
                                    <?= number_format($book['value'] / 1000, 3) ?>
                                </td>
                                <td class="<?= ! $book['is_active'] ? '' : ($book['low'] ? 'low' : ($book['minimum'] === null ? '' : 'good')) ?>">
                                    <?= ! $book['is_active']
                                        ? 'إعادة الطلب متوقفة'
                                        : ($book['low']
                                            ? 'منخفض المخزون'
                                            : ($book['minimum'] === null ? 'لم يحدد الحد' : 'جيد')) ?>
                                </td>
                            </tr>
                        <?php } ?>

                        <?php if ($books->isEmpty()) { ?>
                            <tr>
                                <td colspan="8">لا توجد كتب مطابقة للفلاتر المحددة.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </body>
            </html>
            <?php
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }
}
