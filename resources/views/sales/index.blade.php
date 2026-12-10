<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المبيعات | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 32px 16px;
            background: #f1f4f8;
            color: #172033;
            font-family: Arial, Tahoma, sans-serif;
        }
        .container { max-width: 1100px; margin: 0 auto; }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 22px;
        }
        h1 { margin: 0 0 8px; font-size: 28px; }
        .muted { color: #718096; }
        .card {
            background: #fff;
            border: 1px solid #dce3ed;
            border-radius: 14px;
            box-shadow: 0 10px 28px rgba(31, 45, 61, .06);
            overflow: hidden;
        }
        .toolbar { padding: 16px; border-bottom: 1px solid #e7ecf2; }
        .filter-form {
            display: grid;
            grid-template-columns: minmax(200px, 2fr) repeat(4, minmax(120px, 1fr)) auto;
            align-items: end;
            gap: 12px;
            padding: 16px;
            border-bottom: 1px solid #e7ecf2;
        }
        .filter-form.staff { grid-template-columns: minmax(200px, 2fr) repeat(3, minmax(120px, 1fr)) auto; }
        .filter-form label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; }
        .filter-form input, .filter-form select {
            width: 100%;
            min-height: 40px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #fff;
            color: #172033;
            font: inherit;
        }
        .filter-actions { display: flex; gap: 8px; }
        .button {
            display: inline-block;
            padding: 10px 16px;
            border: 0;
            border-radius: 8px;
            background: #294eaa;
            color: #fff;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }
        .button.secondary { background: #edf1f7; color: #24324a; }
        .alert {
            margin-bottom: 16px;
            padding: 12px 14px;
            border: 1px solid #8fd5a7;
            border-radius: 8px;
            background: #effaf2;
            color: #176b36;
        }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 760px; }
        th, td {
            padding: 14px 16px;
            border-bottom: 1px solid #e7ecf2;
            text-align: right;
            white-space: nowrap;
        }
        th { background: #f7f9fc; color: #53627a; font-weight: 600; }
        tbody tr:last-child td { border-bottom: 0; }
        .number { font-weight: bold; }
        .badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            background: #e9f7ed;
            color: #176b36;
            font-size: 12px;
        }
        .pagination { padding: 16px; }
        .empty { padding: 32px; text-align: center; color: #718096; }
        @media (max-width: 640px) {
            body { padding: 20px 10px; }
            .header { align-items: flex-start; flex-direction: column; }
            h1 { font-size: 24px; }
        }
        @media (max-width: 850px) {
            .filter-form, .filter-form.staff { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .filter-search, .filter-actions { grid-column: 1 / -1; }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>المبيعات</h1>
            <div class="muted">عرض عمليات البيع المسجلة في النظام</div>
        </div>

        <div>
            <a class="button secondary" href="{{ route('books.index') }}">فهرس الكتب</a>
            <a class="button secondary" href="{{ route('reports.sales-returns') }}">سجل المرتجعات</a>
            <a class="button" href="{{ route('sales.create') }}">تسجيل بيع جديد</a>
        </div>
    </header>

    @if (session('success'))
        <div class="alert">{{ session('success') }}</div>
    @endif

    <section class="card">
        <form method="GET" action="{{ route('sales.index') }}" class="filter-form {{ $isAdmin ? 'admin' : 'staff' }}">
            <div class="filter-search">
                <label for="search">ابحث برقم البيع أو الكتاب أو ISBN</label>
                <input id="search" name="search" type="search" value="{{ $search }}"
                       placeholder="رقم الفاتورة أو اسم الكتاب أو ISBN">
            </div>

            @if ($isAdmin)
                <div>
                    <label for="branch_id">الفرع</label>
                    <select id="branch_id" name="branch_id">
                        <option value="">كل الفروع</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(($filters['branch_id'] ?? '') == $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label for="from_date">من تاريخ</label>
                <input id="from_date" name="from_date" type="date" value="{{ $filters['from_date'] ?? '' }}">
            </div>

            <div>
                <label for="to_date">إلى تاريخ</label>
                <input id="to_date" name="to_date" type="date" value="{{ $filters['to_date'] ?? '' }}">
            </div>

            <div>
                <label for="payment_method">طريقة الدفع</label>
                <select id="payment_method" name="payment_method">
                    <option value="">كل الطرق</option>
                    <option value="cash" @selected(($filters['payment_method'] ?? '') === 'cash')>نقدًا</option>
                    <option value="card" @selected(($filters['payment_method'] ?? '') === 'card')>بطاقة</option>
                    <option value="transfer" @selected(($filters['payment_method'] ?? '') === 'transfer')>تحويل</option>
                </select>
            </div>

            <div class="filter-actions">
                <button class="button" type="submit">تصفية</button>
                <a
                    class="button secondary"
                    href="{{ route('sales.export', array_filter($filters, fn ($value) => $value !== '' && $value !== null)) }}"
                >تنزيل CSV</a>
                @if (request()->hasAny(['search', 'branch_id', 'from_date', 'to_date', 'payment_method']))
                    <a class="button secondary" href="{{ route('sales.index') }}">مسح</a>
                @endif
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>رقم البيع</th>
                        <th>الفرع</th>
                        <th>التاريخ</th>
                        <th>طريقة الدفع</th>
                        <th>الإجمالي</th>
                        <th>المرتجعات</th>
                        <th>الحالة</th>
                        <th>التفاصيل</th>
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
                                @if ($sale->returns_count > 0)
                                    {{ number_format($sale->returns_count) }} —
                                    {{ number_format(($sale->returned_total_fils ?? 0) / 1000, 3) }} د.أ
                                @else
                                    <span class="muted">لا يوجد</span>
                                @endif
                            </td>
                            <td><span class="badge">مكتمل</span></td>
                            <td>
                                <a href="{{ route('sales.show', $sale) }}">عرض الفاتورة</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty">
                                لا توجد عمليات بيع حتى الآن. ابدأ بتسجيل عملية بيع جديدة.
                            </td>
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
