<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجل التحويلات | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f5f8; color: #172033; font-family: "Segoe UI", Tahoma, Arial, sans-serif; }
        .container { width: min(1180px, calc(100% - 32px)); margin: 36px auto; }
        .header, .header-actions, .actions, .pagination { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .header { align-items: end; margin-bottom: 22px; }
        .header-actions, .actions { justify-content: flex-start; flex-wrap: wrap; }
        h1 { margin: 0 0 8px; font-size: 29px; }
        h2 { margin: 0 0 16px; font-size: 19px; }
        p { margin: 0; }
        .subtitle, .muted { color: #657089; }
        .card { margin-bottom: 20px; padding: 20px; background: #fff; border: 1px solid #e1e6ee; border-radius: 14px; box-shadow: 0 8px 24px rgb(23 32 51 / 5%); }
        .button { display: inline-block; padding: 10px 15px; border: 0; border-radius: 8px; background: #2449a3; color: #fff; font: inherit; text-decoration: none; cursor: pointer; }
        .button.secondary { background: #edf1f7; color: #26344d; }
        .filters { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 15px; }
        .field label { display: block; margin-bottom: 7px; font-weight: 600; }
        input, select { width: 100%; min-height: 42px; padding: 9px 11px; border: 1px solid #ccd4e0; border-radius: 8px; background: #fff; color: #172033; font: inherit; }
        .actions { margin-top: 15px; }
        .stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 15px; }
        .stat { padding: 15px; border: 1px solid #dce4f1; border-radius: 10px; background: #fbfcfe; }
        .stat strong { display: block; margin-top: 8px; font-size: 22px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: right; }
        th, td { padding: 13px 15px; border-bottom: 1px solid #edf0f4; vertical-align: top; }
        th { background: #f8f9fb; color: #566177; font-size: 13px; white-space: nowrap; }
        .quantity { color: #176b32; font-weight: 700; }
        .empty { padding: 24px 0; color: #657089; }
        .pagination { padding-top: 16px; }
        .pagination a { color: #2449a3; text-decoration: none; }
        @media (max-width: 760px) { .header { align-items: stretch; flex-direction: column; } .filters, .stats { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <main class="container">
        <header class="header">
            <div>
                <h1>سجل نقل المخزون بين الفروع</h1>
                <p class="subtitle">عرض التحويلات المكتملة مع تفاصيل الفرعين والكتاب والمستخدم.</p>
            </div>
            <div class="header-actions">
                <a class="button secondary" href="{{ route('inventory.index') }}">إدارة المخزون</a>
                <a class="button secondary" href="{{ route('dashboard') }}">لوحة التحكم</a>
            </div>
        </header>

        <section class="card">
            <h2>تصفية التحويلات</h2>
            <form method="GET" action="{{ route('inventory.transfers.index') }}">
                <div class="filters">
                    <div class="field">
                        <label for="from_branch_id">الفرع المصدر</label>
                        <select id="from_branch_id" name="from_branch_id">
                            <option value="">كل الفروع</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(($filters['from_branch_id'] ?? '') == $branch->id)>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="to_branch_id">الفرع المستقبِل</label>
                        <select id="to_branch_id" name="to_branch_id">
                            <option value="">كل الفروع</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(($filters['to_branch_id'] ?? '') == $branch->id)>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="book_id">الكتاب</label>
                        <select id="book_id" name="book_id">
                            <option value="">كل الكتب</option>
                            @foreach ($books as $book)
                                <option value="{{ $book->id }}" @selected(($filters['book_id'] ?? '') == $book->id)>
                                    {{ $book->title }} — {{ $book->isbn }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="date_from">من تاريخ</label>
                        <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                    </div>
                    <div class="field">
                        <label for="date_to">إلى تاريخ</label>
                        <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                    </div>
                </div>
                <div class="actions">
                    <button class="button" type="submit">عرض النتائج</button>
                    <a class="button" href="{{ route('inventory.transfers.export', request()->only(['from_branch_id', 'to_branch_id', 'book_id', 'date_from', 'date_to'])) }}">تنزيل CSV</a>
                    <a class="button secondary" href="{{ route('inventory.transfers.index') }}">مسح الفلاتر</a>
                </div>
            </form>
        </section>

        <section class="card stats">
            <div class="stat">
                <span class="muted">عدد عمليات النقل</span>
                <strong>{{ number_format($totalTransfers) }}</strong>
            </div>
            <div class="stat">
                <span class="muted">إجمالي النسخ المنقولة</span>
                <strong>{{ number_format($totalCopies) }}</strong>
            </div>
        </section>

        <section class="card">
            <h2>التحويلات</h2>
            @if ($transfers->isEmpty())
                <p class="empty">لا توجد تحويلات مطابقة للفلاتر.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>التاريخ والوقت</th>
                                <th>الفرع المصدر</th>
                                <th>الفرع المستقبِل</th>
                                <th>الكتاب</th>
                                <th>الكمية</th>
                                <th>المستخدم</th>
                                <th>سبب النقل</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transfers as $transfer)
                                <tr>
                                    <td>{{ $transfer->created_at->format('Y-m-d H:i') }}</td>
                                    <td>{{ $transfer->branch?->name ?? '—' }}</td>
                                    <td>{{ $transfer->transferDestination?->branch?->name ?? '—' }}</td>
                                    <td>
                                        {{ $transfer->book?->title ?? '—' }}
                                        <div class="muted">ISBN: {{ $transfer->book?->isbn ?? '—' }}</div>
                                    </td>
                                    <td class="quantity">{{ abs((int) $transfer->quantity_change) }}</td>
                                    <td>{{ $transfer->createdBy?->name ?? 'غير مسجل' }}</td>
                                    <td>{{ $transfer->note ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($transfers->hasPages())
                    <nav class="pagination" aria-label="صفحات التحويلات">
                        <span>
                            عرض {{ $transfers->firstItem() }}–{{ $transfers->lastItem() }} من {{ $transfers->total() }}
                        </span>
                        <span>
                            @if ($transfers->onFirstPage())
                                <span class="muted">السابق</span>
                            @else
                                <a href="{{ $transfers->previousPageUrl() }}">السابق</a>
                            @endif
                            &nbsp; | &nbsp;
                            @if ($transfers->hasMorePages())
                                <a href="{{ $transfers->nextPageUrl() }}">التالي</a>
                            @else
                                <span class="muted">التالي</span>
                            @endif
                        </span>
                    </nav>
                @endif
            @endif
        </section>
    </main>
</body>
</html>
