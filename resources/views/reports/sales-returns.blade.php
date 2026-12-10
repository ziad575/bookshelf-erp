<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير المرتجعات | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f5f8; color: #172033; font-family: "Segoe UI", Tahoma, Arial, sans-serif; }
        .container { width: min(1150px, calc(100% - 32px)); margin: 32px auto; }
        .header, .actions, .summary { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
        h1 { margin: 0 0 6px; font-size: 27px; }
        h2 { margin: 0 0 14px; font-size: 18px; }
        .muted { color: #657089; }
        .card { margin: 18px 0; padding: 18px; background: #fff; border: 1px solid #e1e6ee; border-radius: 14px; box-shadow: 0 8px 24px rgb(23 32 51 / 5%); }
        .filters { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; align-items: end; }
        label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; }
        input, select { width: 100%; min-height: 40px; padding: 8px 10px; border: 1px solid #ccd4e0; border-radius: 8px; background: #fff; color: inherit; font: inherit; }
        .button { display: inline-block; padding: 9px 13px; border: 0; border-radius: 8px; background: #2449a3; color: #fff; font: inherit; text-decoration: none; cursor: pointer; }
        .secondary { background: #edf1f7; color: #26344d; }
        .actions { justify-content: flex-start; margin-top: 14px; }
        .summary-card { flex: 1; min-width: 190px; padding: 14px; border: 1px solid #d8e1ee; border-radius: 10px; background: #fafbfd; }
        .summary-card span { display: block; }
        .summary-value { margin-top: 5px; font-size: 20px; font-weight: 700; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 11px 9px; border-bottom: 1px solid #e7ebf1; text-align: right; vertical-align: top; }
        th { background: #f7f9fc; color: #566177; white-space: nowrap; font-size: 13px; }
        .number { direction: ltr; text-align: right; white-space: nowrap; }
        .empty { padding: 22px; text-align: center; color: #718096; }
        .pagination { margin-top: 14px; }
        @media (max-width: 800px) { .filters { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 520px) { .filters { grid-template-columns: 1fr; } .container { width: calc(100% - 20px); margin: 16px auto; } }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>تقرير مرتجعات المبيعات</h1>
            <div class="muted">ابحث برقم المرتجع أو رقم البيع، وصفّ النتائج حسب الفرع والتاريخ.</div>
        </div>
        <div class="actions">
            <a class="button secondary" href="{{ route('dashboard') }}">لوحة التحكم</a>
            <a class="button secondary" href="{{ route('sales.index') }}">المبيعات</a>
        </div>
    </header>

    <section class="card">
        <h2>تصفية التقرير</h2>
        <form method="GET" action="{{ route('reports.sales-returns') }}">
            <div class="filters">
                <div>
                    <label for="search">المرتجع أو البيع أو الفرع أو الكتاب أو السبب أو الموظف</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="رقم المرتجع أو الفرع أو ISBN أو السبب أو الموظف">
                </div>
                @if (auth()->user()->role === 'admin')
                    <div>
                        <label for="branch_id">الفرع</label>
                        <select id="branch_id" name="branch_id">
                            <option value="">كل الفروع</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) ($filters['branch_id'] ?? '') === (string) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="from">من تاريخ الإرجاع</label>
                    <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}">
                </div>
                <div>
                    <label for="to">إلى تاريخ الإرجاع</label>
                    <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}">
                </div>
            </div>
            <div class="actions">
                <button class="button" type="submit">عرض التقرير</button>
                <a class="button secondary" href="{{ route('reports.sales-returns') }}">مسح الفلاتر</a>
                <a class="button secondary" href="{{ route('reports.sales-returns.export', array_filter($filters, fn ($value) => $value !== '' && $value !== null)) }}">تنزيل CSV</a>
            </div>
        </form>
    </section>

    <section class="card summary">
        <div class="summary-card"><span class="muted">عدد المرتجعات المطابقة</span><span class="summary-value">{{ number_format($totalReturns) }}</span></div>
        <div class="summary-card"><span class="muted">إجمالي الاستردادات</span><span class="summary-value">{{ number_format($totalRefundFils / 1000, 3) }} د.أ</span></div>
    </section>

    <section class="card">
        <h2>المرتجعات</h2>
        @if ($returns->isEmpty())
            <p class="empty">لا توجد مرتجعات مطابقة للفلاتر.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>رقم المرتجع</th><th>رقم البيع</th><th>الفرع</th><th>التاريخ</th><th>الكتب والكميات</th><th>السبب</th><th>الاسترداد</th><th>المستخدم</th></tr></thead>
                    <tbody>
                    @foreach ($returns as $salesReturn)
                        <tr>
                            <td class="number">{{ $salesReturn->return_number }}</td>
                            <td class="number">
                                @if ($salesReturn->sale)
                                    <a href="{{ route('sales.show', $salesReturn->sale) }}">{{ $salesReturn->sale->sale_number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $salesReturn->branch?->name ?? '—' }}</td>
                            <td class="number">{{ $salesReturn->returned_at->format('Y-m-d H:i') }}</td>
                            <td>
                                @foreach ($salesReturn->items as $item)
                                    <div>{{ $item->saleItem?->book?->title ?? 'كتاب' }} × {{ $item->quantity }}</div>
                                @endforeach
                            </td>
                            <td>{{ $salesReturn->reason ?: '—' }}</td>
                            <td class="number">{{ number_format($salesReturn->refund_total_fils / 1000, 3) }} د.أ</td>
                            <td>{{ $salesReturn->creator?->name ?? 'غير مسجل' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $returns->links() }}</div>
        @endif
    </section>
</main>
</body>
</html>
