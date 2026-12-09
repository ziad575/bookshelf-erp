<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>فاتورة {{ $sale->sale_number }} | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 30px 16px;
            background: #f1f4f8;
            color: #172033;
            font-family: Arial, Tahoma, sans-serif;
        }
        .container { max-width: 950px; margin: 0 auto; }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            margin-bottom: 20px;
        }
        h1 { margin: 0 0 7px; font-size: 27px; }
        h2 { margin: 0 0 16px; font-size: 19px; }
        .muted { color: #718096; }
        .card {
            margin-bottom: 18px;
            padding: 22px;
            background: #fff;
            border: 1px solid #dce3ed;
            border-radius: 14px;
            box-shadow: 0 10px 28px rgba(31, 45, 61, .06);
        }
        .button {
            display: inline-block;
            padding: 10px 15px;
            border-radius: 8px;
            background: #294eaa;
            color: #fff;
            text-decoration: none;
        }
        .button.secondary { background: #edf1f7; color: #24324a; }
        .details {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }
        .detail-label { margin-bottom: 5px; color: #718096; font-size: 13px; }
        .detail-value { font-weight: 600; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 650px; }
        th, td {
            padding: 13px 14px;
            border-bottom: 1px solid #e7ecf2;
            text-align: right;
        }
        th { background: #f7f9fc; color: #53627a; }
        .totals { max-width: 360px; margin: 16px 0 0 auto; }
        .total-line {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            padding: 8px 0;
        }
        .total-line.final {
            margin-top: 6px;
            padding-top: 14px;
            border-top: 1px solid #dce3ed;
            font-size: 20px;
            font-weight: bold;
        }
        .actions { display: flex; gap: 10px; }
        @media (max-width: 650px) {
            .header { align-items: flex-start; flex-direction: column; }
            .details { grid-template-columns: 1fr; }
            .card { padding: 16px; }
        }
        @media print {
            @page { margin: 12mm; }
            body { padding: 0; background: #fff; color: #000; }
            .container { max-width: none; }
            .card { box-shadow: none; break-inside: avoid; }
            .actions { display: none; }
            .table-wrap { overflow: visible; }
            table { min-width: 0; }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>فاتورة بيع</h1>
            <div class="muted">{{ $sale->sale_number }}</div>
        </div>
        <div class="actions">
            @if ($sale->status === 'completed')
                <a class="button secondary" href="{{ route('sales-returns.create', $sale) }}">
                    تسجيل مرتجع
                </a>
            @endif
            <button class="button" type="button" onclick="window.print()">طباعة الفاتورة</button>
            <a class="button secondary" href="{{ route('sales.index') }}">العودة إلى المبيعات</a>
        </div>
    </header>
@if (session('success'))
    <div class="card" style="border-color: #8fd5a7; background: #effaf2; color: #176b36;">
        {{ session('success') }}
    </div>
@endif
    <section class="card">
        <h2>معلومات البيع</h2>

        <div class="details">
            <div>
                <div class="detail-label">رقم البيع</div>
                <div class="detail-value">{{ $sale->sale_number }}</div>
            </div>

            <div>
                <div class="detail-label">الفرع</div>
                <div class="detail-value">{{ $sale->branch->name }}</div>
            </div>

            <div>
                <div class="detail-label">التاريخ والوقت</div>
                <div class="detail-value">{{ $sale->sold_at->format('Y-m-d H:i') }}</div>
            </div>

            <div>
                <div class="detail-label">طريقة الدفع</div>
                <div class="detail-value">
                    @switch($sale->payment_method)
                        @case('cash') نقدًا @break
                        @case('card') بطاقة @break
                        @case('transfer') تحويل @break
                        @default {{ $sale->payment_method }}
                    @endswitch
                </div>
            </div>

            <div>
                <div class="detail-label">الحالة</div>
                <div class="detail-value">مكتمل</div>
            </div>

            <div>
                <div class="detail-label">المستخدم</div>
                <div class="detail-value">{{ $sale->creator?->name ?? 'غير مسجل' }}</div>
            </div>
        </div>
    </section>

    <section class="card">
        <h2>بنود البيع</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>الكتاب</th>
                        <th>ISBN</th>
                        <th>الكمية</th>
                        <th>سعر الوحدة</th>
                        <th>الإجمالي</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items as $item)
                        <tr>
                            <td>{{ $item->book->title }}</td>
                            <td>{{ $item->book->isbn ?? '—' }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ number_format($item->unit_price_fils / 1000, 3) }} د.أ</td>
                            <td>{{ number_format($item->line_total_fils / 1000, 3) }} د.أ</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
@if ($sale->returns->isNotEmpty())
    <section class="card">
        <h2>سجل المرتجعات</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>رقم المرتجع</th>
                        <th>التاريخ</th>
                        <th>الكتاب والكمية</th>
                        <th>مبلغ الاسترداد</th>
                        <th>السبب</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->returns as $return)
                        <tr>
                            <td>{{ $return->return_number }}</td>
                            <td>{{ $return->returned_at->format('Y-m-d H:i') }}</td>
                            <td>
                                @foreach ($return->items as $returnItem)
                                    <div>
                                        {{ $returnItem->saleItem->book->title }}
                                        — {{ $returnItem->quantity }} نسخة
                                    </div>
                                @endforeach
                            </td>
                            <td>{{ number_format($return->refund_total_fils / 1000, 3) }} د.أ</td>
                            <td>{{ $return->reason ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
        <div class="totals">
            <div class="total-line">
                <span>المجموع قبل الخصم</span>
                <strong>{{ number_format($sale->subtotal_fils / 1000, 3) }} د.أ</strong>
            </div>
            <div class="total-line">
                <span>الخصم</span>
                <strong>{{ number_format($sale->discount_fils / 1000, 3) }} د.أ</strong>
            </div>
            <div class="total-line final">
                <span>الإجمالي</span>
                <strong>{{ number_format($sale->total_fils / 1000, 3) }} د.أ</strong>
            </div>
        </div>

        @if ($sale->notes)
            <p><strong>ملاحظات:</strong> {{ $sale->notes }}</p>
        @endif
    </section>
</main>
</body>
</html>
