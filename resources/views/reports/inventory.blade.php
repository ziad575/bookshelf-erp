<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير المخزون</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 32px 18px;
            background: #f1f5f9;
            color: #0f172a;
            font-family: Arial, sans-serif;
            font-size: 14px;
        }

        .container {
            width: min(1100px, 100%);
            margin: 0 auto;
        }

        .header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
        }

        h1, h2, p {
            margin-top: 0;
        }

        h1 {
            margin-bottom: 6px;
            font-size: 24px;
        }

        .muted {
            color: #64748b;
            font-size: 13px;
        }

        .card {
            margin-bottom: 16px;
            padding: 20px;
            background: #fff;
            border: 1px solid #dbe3ef;
            border-radius: 12px;
            box-shadow: 0 5px 18px rgba(15, 23, 42, 0.05);
        }

        .actions, .filters {
            display: flex;
            align-items: end;
            flex-wrap: wrap;
            gap: 10px;
        }

        .field {
            min-width: 220px;
            flex: 1;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        select, input, button, .button {
            min-height: 38px;
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #fff;
            color: #0f172a;
            font: inherit;
        }

        .field select,
        .field input {
            width: 100%;
        }

        button, .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-color: #294eaa;
            background: #294eaa;
            color: #fff;
            cursor: pointer;
            text-decoration: none;
        }

        .button.secondary {
            border-color: #e2e8f0;
            background: #f1f5f9;
            color: #334155;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }

        .summary-item {
            padding: 16px;
            border: 1px solid #dbe3ef;
            border-radius: 9px;
            background: #fbfdff;
        }

        .summary-item span {
            display: block;
            margin-bottom: 8px;
            color: #64748b;
            font-size: 13px;
        }

        .summary-item strong {
            font-size: 20px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            white-space: nowrap;
        }

        th, td {
            padding: 11px 10px;
            border-bottom: 1px solid #e2e8f0;
            text-align: right;
        }

        th {
            background: #f8fafc;
            color: #475569;
            font-size: 13px;
        }

        .badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            background: #e2e8f0;
            color: #475569;
            font-size: 12px;
        }

        .badge.low {
            background: #fee2e2;
            color: #b91c1c;
        }

        .badge.good {
            background: #dcfce7;
            color: #166534;
        }

        .empty {
            padding: 24px;
            color: #64748b;
            text-align: center;
        }

        @media (max-width: 760px) {
            body {
                padding: 18px 10px;
            }

            .header {
                flex-direction: column;
            }

            .summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media print {
            body {
                padding: 0;
                background: #fff;
            }

            .card {
                box-shadow: none;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>تقرير المخزون</h1>
            <p class="muted">
                الفرع: {{ $branch->name }}
            </p>
        </div>

        <div class="actions no-print">
            <a class="button secondary" href="{{ route('dashboard') }}">لوحة التحكم</a>

            <a class="button secondary"
               href="{{ route('inventory.index', ['branch_id' => $branch->id]) }}">
                إدارة المخزون
            </a>

            <a class="button secondary"
               href="{{ route('reports.inventory.export', [
                    'branch_id' => $branch->id,
                    'search' => $search,
                    'low_stock_only' => $lowStockOnly ? 1 : null,
               ]) }}">
                تنزيل Excel
            </a>

            <a class="button secondary"
               href="{{ route('reports.inventory.export.csv', [
                    'branch_id' => $branch->id,
                    'search' => $search,
                    'low_stock_only' => $lowStockOnly ? 1 : null,
               ]) }}">
                تنزيل CSV
            </a>

            <button type="button" onclick="window.print()">طباعة التقرير</button>
        </div>
    </header>

    <section class="card no-print">
        <form method="GET" action="{{ route('reports.inventory') }}" class="filters">
            @if ($isAdmin)
                <div class="field">
                    <label for="branch_id">الفرع</label>
                    <select id="branch_id" name="branch_id" required>
                        @foreach ($branches as $availableBranch)
                            <option value="{{ $availableBranch->id }}"
                                @selected($branch->id == $availableBranch->id)>
                                {{ $availableBranch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @else
                <input type="hidden" name="branch_id" value="{{ $branch->id }}">
            @endif

            <div class="field">
                <label for="search">البحث عن كتاب</label>
                <input
                    id="search"
                    name="search"
                    type="search"
                    value="{{ $search }}"
                    maxlength="150"
                    placeholder="اكتب اسم الكتاب أو ISBN"
                >
            </div>

            <label style="display: flex; align-items: center; gap: 8px; margin: 0 4px 8px;">
                <input
                    type="checkbox"
                    name="low_stock_only"
                    value="1"
                    @checked($lowStockOnly)
                    style="width: auto; min-height: auto;"
                >
                منخفض المخزون فقط
            </label>

            <button type="submit">بحث</button>
        </form>
    </section>

    <section class="card">
        <div class="summary">
            <div class="summary-item">
                <span>الكتب المسجلة في التقرير</span>
                <strong>{{ number_format($totalBooks) }}</strong>
            </div>

            <div class="summary-item">
                <span>إجمالي النسخ في الفرع</span>
                <strong>{{ number_format($totalCopies) }}</strong>
            </div>

            <div class="summary-item">
                <span>كتب عند حد إعادة الطلب أو أقل</span>
                <strong>{{ number_format($lowStockCount) }}</strong>
            </div>

            <div class="summary-item">
                <span>قيمة المخزون بسعر التكلفة</span>
                <strong>{{ number_format($totalValueFils / 1000, 3) }} د.أ</strong>
            </div>
        </div>
    </section>

    <section class="card">
        <h2>تفاصيل الكتب</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>الكتاب</th>
                        <th>ISBN</th>
                        <th>الرصيد الحالي</th>
                        <th>حد إعادة الطلب</th>
                        <th>كمية الطلب المقترحة</th>
                        <th>تكلفة النسخة</th>
                        <th>قيمة الرصيد</th>
                        <th>الحالة</th>
                        <th>إجراء</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($books as $book)
                        <tr>
                            <td>
                                {{ $book->title }}
                                @unless ($book->is_active)
                                    <span class="badge">موقوف</span>
                                @endunless
                            </td>
                            <td>{{ $book->isbn ?: '—' }}</td>
                            <td>{{ number_format($book->current_stock) }}</td>
                            <td>
                                {{ $book->minimum_quantity === null
                                    ? 'غير محدد'
                                    : number_format($book->minimum_quantity) }}
                            </td>
                            <td>
                                {{ ! $book->is_active || $book->minimum_quantity === null
                                    ? '—'
                                    : number_format($book->suggested_order_quantity) }}
                            </td>
                            <td>{{ number_format($book->cost_price_fils / 1000, 3) }} د.أ</td>
                            <td>{{ number_format($book->stock_value_fils / 1000, 3) }} د.أ</td>
                            <td>
                                @if (! $book->is_active)
                                    <span class="badge">إعادة الطلب متوقفة</span>
                                @elseif ($book->is_low_stock)
                                    <span class="badge low">منخفض المخزون</span>
                                @elseif ($book->minimum_quantity === null)
                                    <span class="badge">لم يحدد الحد</span>
                                @else
                                    <span class="badge good">جيد</span>
                                @endif
                            </td>
                            <td>
                                @if ($isAdmin && $book->is_active && $book->suggested_order_quantity > 0)
                                    <a class="button secondary"
                                       href="{{ route('purchase-orders.index', [
                                            'branch_id' => $branch->id,
                                            'suggested_book_id' => $book->id,
                                            'suggested_quantity' => $book->suggested_order_quantity,
                                       ]) }}">
                                        إنشاء مسودة شراء
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="empty">لا توجد كتب مطابقة للفلاتر المحددة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
