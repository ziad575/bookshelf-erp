<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>أمر شراء {{ $purchaseOrder->order_number }}</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 28px;
            background: #f1f5f9;
            color: #172033;
            font-family: Arial, Tahoma, sans-serif;
            font-size: 14px;
        }

        .page {
            width: min(900px, 100%);
            margin: 0 auto;
            padding: 32px;
            background: #fff;
            border: 1px solid #dce3ed;
            border-radius: 12px;
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin: 0 auto 16px;
            width: min(900px, 100%);
        }

        .button {
            display: inline-block;
            padding: 10px 14px;
            border: 0;
            border-radius: 7px;
            background: #294eaa;
            color: #fff;
            font: inherit;
            text-decoration: none;
            cursor: pointer;
        }

        .button.secondary {
            background: #e9eef6;
            color: #26344d;
        }

        .heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #294eaa;
        }

        .brand {
            color: #294eaa;
            font-size: 20px;
            font-weight: bold;
        }

        h1 {
            margin: 0 0 6px;
            font-size: 24px;
        }

        h2 {
            margin: 24px 0 12px;
            font-size: 17px;
        }

        .muted {
            color: #64748b;
            font-size: 13px;
        }

        .order-number {
            font-size: 16px;
            font-weight: bold;
            text-align: left;
        }

        .status {
            display: inline-block;
            margin-top: 8px;
            padding: 5px 10px;
            border-radius: 20px;
            background: #edf1f7;
            color: #33415c;
            font-size: 12px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px 24px;
            margin-top: 20px;
        }

        .info-item {
            padding: 10px 0;
            border-bottom: 1px solid #e7ecf2;
        }

        .cancellation-box {
            margin-top: 20px;
            padding: 14px 16px;
            border: 1px solid #f0c98b;
            border-radius: 8px;
            background: #fff8eb;
        }

        .cancellation-box div { margin-top: 7px; }

        .info-label {
            display: block;
            margin-bottom: 5px;
            color: #64748b;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 11px 10px;
            border: 1px solid #dce3ed;
            text-align: right;
        }

        th {
            background: #f3f6fa;
        }

        .number {
            text-align: left;
            white-space: nowrap;
        }

        tfoot td {
            font-weight: bold;
            background: #f8fafc;
        }

        .notes {
            min-height: 45px;
            padding: 12px;
            border: 1px solid #dce3ed;
            border-radius: 6px;
            white-space: pre-wrap;
        }

        .signature-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 40px;
            margin-top: 55px;
        }

        .signature {
            padding-top: 10px;
            border-top: 1px solid #64748b;
            text-align: center;
            color: #475569;
        }

        @media (max-width: 600px) {
            body {
                padding: 10px;
            }

            .page {
                padding: 18px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            @page {
                size: A4;
                margin: 14mm;
            }

            body {
                padding: 0;
                background: #fff;
            }

            .page {
                width: 100%;
                padding: 0;
                border: 0;
                border-radius: 0;
            }

            .no-print {
                display: none !important;
            }

            thead {
                display: table-header-group;
            }

            tr {
                page-break-inside: avoid;
            }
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

        $totalFils = $purchaseOrder->items->sum(
            fn ($item) => $item->quantity_ordered * $item->unit_cost_fils
        );
    @endphp

    <div class="toolbar no-print">
        <a class="button secondary" href="{{ route('purchase-orders.index') }}">
            العودة إلى أوامر الشراء
        </a>

        <button class="button" type="button" onclick="window.print()">
            طباعة / حفظ PDF
        </button>
    </div>

    <main class="page">
        <header class="heading">
            <div>
                <div class="brand">BookShelf ERP</div>
                <h1>أمر شراء</h1>
                <div class="muted">طلب توريد كتب للمخزون</div>
            </div>

            <div class="order-number">
                {{ $purchaseOrder->order_number }}
                <br>
                <span class="status">
                    {{ $statusLabels[$purchaseOrder->status] ?? $purchaseOrder->status }}
                </span>
            </div>
        </header>

        <section class="info-grid">
            <div class="info-item">
                <span class="info-label">المورد</span>
                <strong>{{ $purchaseOrder->supplier->name }}</strong>
            </div>

            <div class="info-item">
                <span class="info-label">الفرع المستلم</span>
                <strong>{{ $purchaseOrder->branch->name }}</strong>
            </div>

            <div class="info-item">
                <span class="info-label">تاريخ الطلب</span>
                <strong>{{ $purchaseOrder->ordered_at->format('Y-m-d') }}</strong>
            </div>

            <div class="info-item">
                <span class="info-label">تاريخ الوصول المتوقع</span>
                <strong>
                    {{ $purchaseOrder->expected_at
                        ? $purchaseOrder->expected_at->format('Y-m-d')
                        : 'غير محدد' }}
                </strong>
            </div>
        </section>

        @if ($purchaseOrder->cancelled_at)
            <section class="cancellation-box">
                <strong>معلومات إلغاء المسودة</strong>
                <div>تاريخ الإلغاء: {{ $purchaseOrder->cancelled_at->format('Y-m-d H:i') }}</div>
                <div>أُلغي بواسطة: {{ $purchaseOrder->cancelledBy?->name ?? 'غير مسجل' }}</div>
                <div>سبب الإلغاء: {{ $purchaseOrder->cancellation_reason ?: '—' }}</div>
            </section>
        @endif

        <h2>بنود الطلب</h2>

        <table>
            <thead>
                <tr>
                    <th>رقم</th>
                    <th>الكتاب</th>
                    <th>ISBN</th>
                    <th>الكمية</th>
                    <th>تكلفة الوحدة</th>
                    <th>الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($purchaseOrder->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->book->title }}</td>
                        <td>{{ $item->book->isbn ?: '—' }}</td>
                        <td>{{ number_format($item->quantity_ordered) }}</td>
                        <td class="number">
                            {{ number_format($item->unit_cost_fils / 1000, 3) }} د.أ
                        </td>
                        <td class="number">
                            {{ number_format(
                                ($item->quantity_ordered * $item->unit_cost_fils) / 1000,
                                3
                            ) }} د.أ
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center;">
                            لا توجد بنود في أمر الشراء.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5">الإجمالي</td>
                    <td class="number">{{ number_format($totalFils / 1000, 3) }} د.أ</td>
                </tr>
            </tfoot>
        </table>

        @if ($purchaseOrder->notes)
            <h2>ملاحظات</h2>
            <div class="notes">{{ $purchaseOrder->notes }}</div>
        @endif

        <div class="signature-grid">
            <div class="signature">توقيع المورد</div>
            <div class="signature">اعتماد مسؤول الشراء</div>
        </div>
    </main>
</body>
</html>
