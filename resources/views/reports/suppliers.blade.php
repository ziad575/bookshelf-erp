<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير الموردين | BookShelf ERP</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f3f5f8;
            color: #172033;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }

        .container {
            width: min(1150px, calc(100% - 32px));
            margin: 36px auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 16px;
            margin-bottom: 20px;
        }

        h1 { margin: 0 0 8px; font-size: 28px; }
        h2 { margin: 0 0 16px; font-size: 18px; }
        .subtitle { margin: 0; color: #657089; }

        .card {
            margin-bottom: 18px;
            padding: 18px;
            background: #fff;
            border: 1px solid #e1e6ee;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgb(23 32 51 / 5%);
        }

        .filters {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            align-items: end;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 600;
        }

        input, select {
            width: 100%;
            min-height: 40px;
            padding: 8px 10px;
            border: 1px solid #ccd4e0;
            border-radius: 8px;
            background: #fff;
            color: #172033;
            font: inherit;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 14px;
        }

        .button {
            display: inline-block;
            padding: 9px 13px;
            border: 0;
            border-radius: 8px;
            background: #2449a3;
            color: #fff;
            font: inherit;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
        }

        .button.secondary {
            background: #edf1f7;
            color: #26344d;
        }

        .button.small {
            padding: 7px 10px;
            font-size: 13px;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .summary-card {
            padding: 15px;
            border: 1px solid #dce3ed;
            border-radius: 10px;
            background: #fbfcfe;
        }

        .summary-label {
            display: block;
            color: #657089;
            font-size: 13px;
        }

        .summary-value {
            display: block;
            margin-top: 7px;
            font-size: 20px;
            font-weight: 700;
        }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: right;
        }

        th, td {
            padding: 11px 10px;
            border-bottom: 1px solid #edf0f4;
            vertical-align: middle;
            white-space: nowrap;
        }

        th {
            background: #f8f9fb;
            color: #566177;
            font-size: 13px;
        }

        .empty {
            padding: 22px 0;
            color: #657089;
            text-align: center;
        }

        @media (max-width: 800px) {
            .filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .summary { grid-template-columns: 1fr; }
        }

        @media (max-width: 560px) {
            .container { width: calc(100% - 20px); margin: 20px auto; }
            .header { display: block; }
            .filters { grid-template-columns: 1fr; }
            .header .button { margin-top: 12px; }
        }
    </style>
</head>
<body>
    @php
        $exportFilters = array_filter(
            $filters,
            fn ($value) => $value !== '' && $value !== null
        );
    @endphp

    <main class="container">
        <header class="header">
            <div>
                <h1>تقرير الموردين</h1>
                <p class="subtitle">ملخص أوامر الشراء وقيمتها لكل مورد.</p>
            </div>

            <div class="actions">
                <a class="button secondary" href="{{ route('purchase-orders.index') }}">
                    أوامر الشراء
                </a>
                <a class="button secondary" href="{{ route('dashboard') }}">
                    لوحة التحكم
                </a>
                <a
                    class="button"
                    href="{{ route('reports.suppliers.export', $exportFilters) }}"
                >
                    تنزيل Excel
                </a>
                <a
                    class="button secondary"
                    href="{{ route('reports.suppliers.export.csv', $exportFilters) }}"
                >
                    تنزيل CSV
                </a>
            </div>
        </header>

        <section class="card">
            <h2>تصفية التقرير</h2>

            <form method="GET" action="{{ route('reports.suppliers') }}">
                <div class="filters">
                    <div>
                        <label for="search">البحث بالمورد أو رقم الطلب أو الكتاب أو ISBN</label>
                        <input
                            id="search"
                            type="search"
                            name="search"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="اسم المورد أو رقم الطلب أو عنوان الكتاب أو ISBN"
                        >
                    </div>

                    <div>
                        <label for="supplier_id">المورد</label>
                        <select id="supplier_id" name="supplier_id">
                            <option value="">كل الموردين</option>
                            @foreach ($suppliers as $supplier)
                                <option
                                    value="{{ $supplier->id }}"
                                    @selected((string) ($filters['supplier_id'] ?? '') === (string) $supplier->id)
                                >
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="branch_id">الفرع</label>
                        <select id="branch_id" name="branch_id">
                            <option value="">كل الفروع</option>
                            @foreach ($branches as $branch)
                                <option
                                    value="{{ $branch->id }}"
                                    @selected((string) ($filters['branch_id'] ?? '') === (string) $branch->id)
                                >
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status">حالة الطلب</label>
                        <select id="status" name="status">
                            <option value="">كل الحالات</option>
                            <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>مسودة</option>
                            <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>معتمد</option>
                            <option value="received" @selected(($filters['status'] ?? '') === 'received')>مستلم</option>
                            <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>مغلق</option>
                            <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>ملغى</option>
                        </select>
                    </div>

                    <div>
                        <label for="from">تاريخ الطلب من</label>
                        <input
                            id="from"
                            type="date"
                            name="from"
                            value="{{ $filters['from'] ?? '' }}"
                        >
                    </div>

                    <div>
                        <label for="to">تاريخ الطلب إلى</label>
                        <input
                            id="to"
                            type="date"
                            name="to"
                            value="{{ $filters['to'] ?? '' }}"
                        >
                    </div>

                    <div>
                        <label for="expected_from">الوصول المتوقع من</label>
                        <input
                            id="expected_from"
                            type="date"
                            name="expected_from"
                            value="{{ $filters['expected_from'] ?? '' }}"
                        >
                    </div>

                    <div>
                        <label for="expected_to">الوصول المتوقع إلى</label>
                        <input
                            id="expected_to"
                            type="date"
                            name="expected_to"
                            value="{{ $filters['expected_to'] ?? '' }}"
                        >
                    </div>
                </div>

                <div class="actions">
                    <button class="button" type="submit">عرض التقرير</button>
                    <a class="button secondary" href="{{ route('reports.suppliers') }}">
                        مسح الفلاتر
                    </a>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="summary">
                <div class="summary-card">
                    <span class="summary-label">عدد الموردين في النتائج</span>
                    <span class="summary-value">{{ number_format($totalSuppliers) }}</span>
                </div>

                <div class="summary-card">
                    <span class="summary-label">عدد أوامر الشراء</span>
                    <span class="summary-value">{{ number_format($totalOrders) }}</span>
                </div>

                <div class="summary-card">
                    <span class="summary-label">إجمالي المشتريات</span>
                    <span class="summary-value">
                        {{ number_format($totalAmountFils / 1000, 3) }} د.أ
                    </span>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>ملخص الموردين</h2>

            @if ($supplierReports->isEmpty())
                <p class="empty">لا توجد طلبات شراء مطابقة للفلاتر.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>المورد</th>
                                <th>عدد الطلبات</th>
                                <th>مسودة</th>
                                <th>معتمد</th>
                                <th>مستلم</th>
                                <th>مغلق</th>
                                <th>ملغى</th>
                                <th>إجمالي المشتريات</th>
                                <th>آخر طلب شراء</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($supplierReports as $row)
                                <tr>
                                    <td><strong>{{ $row->supplier->name }}</strong></td>
                                    <td>{{ number_format($row->order_count) }}</td>
                                    <td>{{ number_format($row->draft_count) }}</td>
                                    <td>{{ number_format($row->approved_count) }}</td>
                                    <td>{{ number_format($row->received_count) }}</td>
                                    <td>{{ number_format($row->closed_count) }}</td>
                                    <td>{{ number_format($row->cancelled_count) }}</td>
                                    <td>
                                        {{ number_format($row->total_amount_fils / 1000, 3) }} د.أ
                                    </td>
                                    <td>{{ $row->last_order_at?->format('Y-m-d') ?? '—' }}</td>
                                    <td>
                                        <a
                                            class="button secondary small"
                                            href="{{ route('reports.purchase-orders', ['supplier_id' => $row->supplier->id]) }}"
                                        >
                                            عرض أوامر الشراء
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>
</body>
</html>
