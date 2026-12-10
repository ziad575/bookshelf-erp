<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير المبيعات | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 30px 16px;
            background: #f1f4f8;
            color: #172033;
            font-family: Arial, Tahoma, sans-serif;
        }
        .container { max-width: 1150px; margin: 0 auto; }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 20px;
        }
        h1 { margin: 0 0 7px; font-size: 27px; }
        h2 { margin: 0 0 16px; font-size: 19px; }
        .muted { color: #718096; }
        .card {
            margin-bottom: 18px;
            padding: 20px;
            background: #fff;
            border: 1px solid #dce3ed;
            border-radius: 14px;
            box-shadow: 0 10px 28px rgba(31, 45, 61, .06);
        }
        .filters {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            align-items: end;
            gap: 14px;
        }
        label { display: block; margin-bottom: 7px; font-weight: 600; }
        input, select {
            width: 100%;
            min-height: 41px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #fff;
            font: inherit;
        }
        .button {
            display: inline-block;
            padding: 10px 15px;
            border: 0;
            border-radius: 8px;
            background: #294eaa;
            color: #fff;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            font: inherit;
        }
        .button.secondary { background: #edf1f7; color: #24324a; }
        .metrics {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }
        .metric {
            padding: 17px;
            border: 1px solid #e5eaf1;
            border-radius: 10px;
            background: #fbfcfe;
        }
        .metric-label { margin-bottom: 9px; color: #718096; }
        .metric-value { font-size: 23px; font-weight: bold; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 700px; }
        th, td {
            padding: 12px 13px;
            border-bottom: 1px solid #e7ecf2;
            text-align: right;
            white-space: nowrap;
        }
        th { background: #f7f9fc; color: #53627a; }
        tbody tr:last-child td { border-bottom: 0; }
        .empty { padding: 24px; text-align: center; color: #718096; }
        .number { font-weight: 600; }
        .pagination { margin-top: 14px; }
        .error { margin-top: 5px; color: #b42318; font-size: 13px; }
        .links { display: flex; gap: 9px; }
        @media (max-width: 800px) {
            .filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .metrics { grid-template-columns: 1fr; }
        }
        @media (max-width: 520px) {
            body { padding: 20px 10px; }
            .header { align-items: flex-start; flex-direction: column; }
            .filters { grid-template-columns: 1fr; }
            .card { padding: 15px; }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>تقرير المبيعات</h1>
            <div class="muted">ملخص المبيعات والخصومات والكتب الأكثر بيعًا</div>
        </div>

        <nav class="links">
            <a class="button secondary" href="{{ route('sales.index') }}">المبيعات</a>
            <a class="button secondary" href="{{ route('inventory.index') }}">المخزون</a>

        </nav>
    </header>

    <section class="card">
        <h2>تصفية التقرير</h2>

        <form method="GET" action="{{ route('reports.sales') }}" class="filters">
            <div>
                <label for="from">من تاريخ</label>
                <input id="from" name="from" type="date" value="{{ $from }}">
                @error('from') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div>
                <label for="to">إلى تاريخ</label>
                <input id="to" name="to" type="date" value="{{ $to }}">
                @error('to') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div>
                <label for="branch_id">الفرع</label>
                <select id="branch_id" name="branch_id">
                    @if (auth()->user()->role === 'admin')
                        <option value="">كل الفروع</option>
                    @endif
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected($selectedBranch == $branch->id)>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="payment_method">طريقة الدفع</label>
                <select id="payment_method" name="payment_method">
                    <option value="">كل الطرق</option>
                    <option value="cash" @selected($selectedPayment === 'cash')>نقدًا</option>
                    <option value="card" @selected($selectedPayment === 'card')>بطاقة</option>
                    <option value="transfer" @selected($selectedPayment === 'transfer')>تحويل</option>
                </select>
            </div>

            <button class="button" type="submit">عرض التقرير</button>

        </form>
        <a
            class="button secondary"
            href="{{ route('reports.sales.export', array_filter([
                'from' => $from,
                'to' => $to,
                'branch_id' => $selectedBranch,
                'payment_method' => $selectedPayment,
            ], fn ($value) => $value !== '' && $value !== null)) }}"
        >تنزيل Excel</a>
        <a
            class="button"
            href="{{ route('reports.sales.export.csv', array_filter([
                'from' => $from,
                'to' => $to,
                'branch_id' => $selectedBranch,
                'payment_method' => $selectedPayment,
            ], fn ($value) => $value !== '' && $value !== null)) }}"
        >تنزيل CSV</a>
    </section>

    <section class="card">
        <h2>ملخص الفترة من {{ $from }} إلى {{ $to }}</h2>

        <div class="metrics">
    <div class="metric">
        <div class="metric-label">عدد عمليات البيع المكتملة</div>
        <div class="metric-value">{{ number_format($summary['count']) }}</div>
    </div>

    <div class="metric">
        <div class="metric-label">المبيعات بعد الخصم وقبل المرتجعات</div>
        <div class="metric-value">
            {{ number_format($summary['sales_total_fils'] / 1000, 3) }} د.أ
        </div>
    </div>

    <div class="metric">
        <div class="metric-label">إجمالي الخصومات</div>
        <div class="metric-value">
            {{ number_format($summary['discount_total_fils'] / 1000, 3) }} د.أ
        </div>
    </div>

    <div class="metric">
        <div class="metric-label">إجمالي مبالغ المرتجعات</div>
        <div class="metric-value">
            {{ number_format($summary['refund_total_fils'] / 1000, 3) }} د.أ
        </div>
    </div>

    <div class="metric">
        <div class="metric-label">صافي المبيعات بعد المرتجعات</div>
        <div class="metric-value">
            {{ number_format($summary['net_total_fils'] / 1000, 3) }} د.أ
        </div>
    </div>
</div>
    </section>

    <section class="card">
    <h2>الكتب الأكثر مبيعًا</h2>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>الكتاب</th>
                    <th>ISBN</th>
                    <th>النسخ المباعة</th>
                    <th>النسخ المرتجعة</th>
                    <th>صافي النسخ</th>
                    <th>قيمة البنود قبل المرتجعات</th>
                    <th>مبالغ استردادها</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($topBooks as $book)
                    <tr>
                        <td>{{ $book->title }}</td>
                        <td>{{ $book->isbn ?? '—' }}</td>
                        <td>{{ number_format($book->units_sold) }}</td>
                        <td>{{ number_format($book->units_returned) }}</td>
                        <td>{{ number_format($book->units_net) }}</td>
                        <td>
                            {{ number_format($book->gross_items_fils / 1000, 3) }} د.أ
                        </td>
                        <td>
                            {{ number_format($book->refunds_fils / 1000, 3) }} د.أ
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">لا توجد مبيعات مكتملة في الفترة المحددة.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

    <section class="card">
        <h2>عمليات البيع في الفترة المحددة</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>رقم البيع</th>
                        <th>الفرع</th>
                        <th>التاريخ</th>
                        <th>طريقة الدفع</th>
                        <th>الإجمالي</th>
                        <th>الفاتورة</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td class="number">{{ $sale->sale_number }}</td>
                            <td>{{ $sale->branch->name }}</td>
                            <td>{{ $sale->sold_at->format('Y-m-d H:i') }}</td>
                            <td>
                                @switch($sale->payment_method)
                                    @case('cash') نقدًا @break
                                    @case('card') بطاقة @break
                                    @case('transfer') تحويل @break
                                    @default {{ $sale->payment_method }}
                                @endswitch
                            </td>
                            <td class="number">
                                {{ number_format($sale->total_fils / 1000, 3) }} د.أ
                            </td>
                            <td>
                                <a href="{{ route('sales.show', $sale) }}">عرض الفاتورة</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">لا توجد عمليات بيع في الفترة المحددة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sales->hasPages())
            <div class="pagination">
                {{ $sales->links() }}
            </div>
        @endif
    </section>
</main>
</body>
</html>
