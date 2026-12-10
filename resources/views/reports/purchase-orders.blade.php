<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير أوامر الشراء | BookShelf ERP</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f3f5f8;
            color: #172033;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }

        .container {
            width: min(1200px, calc(100% - 32px));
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
        .subtitle, .muted { color: #657089; }
        .subtitle { margin: 0; }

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
            grid-template-columns: repeat(4, minmax(0, 1fr));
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

        .summary {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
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
            vertical-align: top;
        }

        th {
            background: #f8f9fb;
            color: #566177;
            font-size: 13px;
            white-space: nowrap;
        }

        .status {
            display: inline-block;
            padding: 4px 9px;
            border-radius: 20px;
            background: #edf1f7;
            color: #33415c;
            font-size: 12px;
            white-space: nowrap;
        }

        .details-row td { background: #fbfcfe; }
        details summary { color: #2449a3; cursor: pointer; }
        .items-table { margin-top: 10px; }
        .items-table th, .items-table td { padding: 8px; }

        .pagination {
            display: flex;
            justify-content: space-between;
            padding-top: 16px;
        }

        .pagination a {
            color: #2449a3;
            text-decoration: none;
        }

        .empty {
            padding: 22px 0;
            color: #657089;
            text-align: center;
        }

        @media (max-width: 850px) {
            .filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 600px) {
            .container { width: calc(100% - 20px); margin: 20px auto; }
            .header { display: block; }
            .header .button { margin-top: 12px; }
            .filters, .summary { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    @php
        $statusLabels = [
            'draft' => 'مسودة',
            'approved' => 'معتمد',
            'received' => 'مستلم',
            'closed' => 'مغلق',
            'cancelled' => 'ملغى',
        ];

        $exportFilters = array_filter(
            $filters,
            fn ($value) => $value !== '' && $value !== null
        );
    @endphp

    <main class="container">
        <header class="header">
            <div>
                <h1>تقرير أوامر الشراء</h1>
                <p class="subtitle">عرض الطلبات المسجلة وإجمالياتها حسب الفلاتر المحددة.</p>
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
                    href="{{ route('reports.purchase-orders.export', $exportFilters) }}"
                >
                    تنزيل Excel
                </a>
                <a
                    class="button secondary"
                    href="{{ route('reports.purchase-orders.export.csv', $exportFilters) }}"
                >
                    تنزيل CSV
                </a>
            </div>
        </header>

        <section class="card">
            <h2>تصفية التقرير</h2>

            <form method="GET" action="{{ route('reports.purchase-orders') }}">
                <div class="filters">
                    <div>
                        <label for="search">البحث برقم الطلب أو المورد أو الكتاب أو ISBN</label>
                        <input
                            id="search"
                            type="search"
                            name="search"
                            value="{{ $filters['search'] }}"
                            placeholder="مثال: PO-2026 أو اسم المورد أو عنوان الكتاب أو ISBN"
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
                        <label for="status">الحالة</label>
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

                    <div>
                        <label for="cancelled_from">تاريخ الإلغاء من</label>
                        <input
                            id="cancelled_from"
                            type="date"
                            name="cancelled_from"
                            value="{{ $filters['cancelled_from'] ?? '' }}"
                        >
                    </div>

                    <div>
                        <label for="cancelled_to">تاريخ الإلغاء إلى</label>
                        <input
                            id="cancelled_to"
                            type="date"
                            name="cancelled_to"
                            value="{{ $filters['cancelled_to'] ?? '' }}"
                        >
                    </div>
                </div>

                <div class="actions">
                    <button class="button" type="submit">عرض التقرير</button>
                    <a class="button secondary" href="{{ route('reports.purchase-orders') }}">
                        مسح الفلاتر
                    </a>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="summary">
                <div class="summary-card">
                    <span class="summary-label">عدد أوامر الشراء المطابقة</span>
                    <span class="summary-value">{{ number_format($totalOrders) }}</span>
                </div>

                <div class="summary-card">
                    <span class="summary-label">إجمالي قيمة الطلبات المطابقة</span>
                    <span class="summary-value">
                        {{ number_format($totalAmountFils / 1000, 3) }} د.أ
                    </span>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>الطلبات</h2>

            @if ($purchaseOrders->isEmpty())
                <p class="empty">لا توجد أوامر شراء مطابقة للفلاتر.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>رقم الطلب</th>
                                <th>المورد</th>
                                <th>الفرع</th>
                                <th>تاريخ الطلب</th>
                                <th>الوصول المتوقع</th>
                                <th>تاريخ الإلغاء</th>
                                <th>أُلغي بواسطة</th>
                                <th>سبب الإلغاء</th>
                                <th>عدد البنود</th>
                                <th>الإجمالي</th>
                                <th>الحالة</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($purchaseOrders as $purchaseOrder)
                                @php
                                    $orderTotalFils = $purchaseOrder->items->sum(
                                        fn ($item) => (int) $item->quantity_ordered
                                            * (int) $item->unit_cost_fils
                                    );
                                @endphp

                                <tr>
                                    <td><strong>{{ $purchaseOrder->order_number }}</strong></td>
                                    <td>{{ $purchaseOrder->supplier->name }}</td>
                                    <td>{{ $purchaseOrder->branch->name }}</td>
                                    <td>{{ $purchaseOrder->ordered_at?->format('Y-m-d') }}</td>
                                    <td>{{ $purchaseOrder->expected_at?->format('Y-m-d') ?? '—' }}</td>
                                    <td>{{ $purchaseOrder->cancelled_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                    <td>{{ $purchaseOrder->cancelledBy?->name ?? '—' }}</td>
                                    <td>{{ $purchaseOrder->cancellation_reason ?: '—' }}</td>
                                    <td>{{ $purchaseOrder->items->count() }}</td>
                                    <td>{{ number_format($orderTotalFils / 1000, 3) }} د.أ</td>
                                    <td>
                                        <span class="status">
                                            {{ $statusLabels[$purchaseOrder->status] ?? $purchaseOrder->status }}
                                        </span>
                                    </td>
                                    <td>
                                        <a
                                            class="button secondary"
                                            href="{{ route('purchase-orders.print', $purchaseOrder) }}"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            طباعة
                                        </a>
                                    </td>
                                </tr>

                                <tr class="details-row">
                                    <td colspan="12">
                                        <details>
                                            <summary>عرض بنود الطلب</summary>

                                            <div class="table-wrap">
                                                <table class="items-table">
                                                    <thead>
                                                        <tr>
                                                            <th>الكتاب</th>
                                                            <th>ISBN</th>
                                                            <th>الكمية المطلوبة</th>
                                                            <th>الكمية المستلمة</th>
                                                            <th>تكلفة الوحدة</th>
                                                            <th>الإجمالي</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($purchaseOrder->items as $item)
                                                            <tr>
                                                                <td>{{ $item->book->title }}</td>
                                                                <td>{{ $item->book->isbn ?? '—' }}</td>
                                                                <td>{{ $item->quantity_ordered }}</td>
                                                                <td>{{ $item->quantity_received }}</td>
                                                                <td>
                                                                    {{ number_format($item->unit_cost_fils / 1000, 3) }} د.أ
                                                                </td>
                                                                <td>
                                                                    {{ number_format(($item->quantity_ordered * $item->unit_cost_fils) / 1000, 3) }} د.أ
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($purchaseOrders->hasPages())
                    <nav class="pagination" aria-label="صفحات التقرير">
                        @if ($purchaseOrders->onFirstPage())
                            <span class="muted">السابق</span>
                        @else
                            <a href="{{ $purchaseOrders->previousPageUrl() }}">السابق</a>
                        @endif

                        <span>
                            صفحة {{ $purchaseOrders->currentPage() }}
                            من {{ $purchaseOrders->lastPage() }}
                        </span>

                        @if ($purchaseOrders->hasMorePages())
                            <a href="{{ $purchaseOrders->nextPageUrl() }}">التالي</a>
                        @else
                            <span class="muted">التالي</span>
                        @endif
                    </nav>
                @endif
            @endif
        </section>
    </main>
</body>
</html>
