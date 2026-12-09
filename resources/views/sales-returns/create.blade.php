<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مرتجع بيع {{ $sale->sale_number }} | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 30px 16px;
            background: #f1f4f8;
            color: #172033;
            font-family: Arial, Tahoma, sans-serif;
        }
        .container { max-width: 1000px; margin: 0 auto; }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 20px;
        }
        h1 { margin: 0 0 7px; font-size: 26px; }
        h2 { margin: 0 0 15px; font-size: 19px; }
        .muted { color: #718096; }
        .card {
            margin-bottom: 18px;
            padding: 20px;
            background: #fff;
            border: 1px solid #dce3ed;
            border-radius: 14px;
            box-shadow: 0 10px 28px rgba(31, 45, 61, .06);
        }
        .button {
            display: inline-block;
            padding: 10px 15px;
            border: 0;
            border-radius: 8px;
            background: #294eaa;
            color: #fff;
            text-decoration: none;
            cursor: pointer;
            font: inherit;
        }
        .button.secondary { background: #edf1f7; color: #24324a; }
        .details {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }
        .detail-label { margin-bottom: 5px; color: #718096; font-size: 13px; }
        .detail-value { font-weight: 600; }
        label { display: block; margin-bottom: 7px; font-weight: 600; }
        input, textarea {
            width: 100%;
            min-height: 41px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #fff;
            font: inherit;
        }
        textarea { min-height: 80px; resize: vertical; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 760px; }
        th, td {
            padding: 12px 13px;
            border-bottom: 1px solid #e7ecf2;
            text-align: right;
            vertical-align: middle;
        }
        th { background: #f7f9fc; color: #53627a; }
        .quantity { max-width: 120px; }
        .hint { margin-top: 5px; color: #718096; font-size: 12px; }
        .alert {
            margin-bottom: 16px;
            padding: 12px 14px;
            border: 1px solid #f0b7b7;
            border-radius: 8px;
            background: #fff4f4;
            color: #9b1c1c;
        }
        .total {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #dce3ed;
            font-size: 19px;
            font-weight: bold;
        }
        .actions { display: flex; gap: 10px; margin-top: 18px; }
        @media (max-width: 650px) {
            .header { align-items: flex-start; flex-direction: column; }
            .details { grid-template-columns: 1fr; }
            .card { padding: 15px; }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>تسجيل مرتجع</h1>
            <div class="muted">فاتورة البيع: {{ $sale->sale_number }}</div>
        </div>

        <a class="button secondary" href="{{ route('sales.show', $sale) }}">العودة إلى الفاتورة</a>
    </header>

    @if ($errors->any())
        <div class="alert">
            <strong>تعذّر تسجيل المرتجع:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card">
        <h2>معلومات البيع الأصلية</h2>
        <div class="details">
            <div>
                <div class="detail-label">الفرع</div>
                <div class="detail-value">{{ $sale->branch->name }}</div>
            </div>
            <div>
                <div class="detail-label">تاريخ البيع</div>
                <div class="detail-value">{{ $sale->sold_at->format('Y-m-d H:i') }}</div>
            </div>
            <div>
                <div class="detail-label">إجمالي الفاتورة</div>
                <div class="detail-value">
                    {{ number_format($sale->total_fils / 1000, 3) }} د.أ
                </div>
            </div>
        </div>
    </section>

    <form id="return-form" method="POST" action="{{ route('sales-returns.store', $sale) }}">
        @csrf

        <section class="card">
            <h2>اختر الكميات المرتجعة</h2>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>الكتاب</th>
                            <th>الكمية المباعة</th>
                            <th>المتبقي للإرجاع</th>
                            <th>الكمية المرتجعة</th>
                            <th>استرداد الوحدة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sale->items as $index => $item)
                            @php
                                $alreadyReturned = $item->returns->sum('quantity');
                                $remaining = $item->quantity - $alreadyReturned;
                                $unitRefundFils = $sale->subtotal_fils > 0
                                    ? intdiv($item->unit_price_fils * $sale->total_fils, $sale->subtotal_fils)
                                    : 0;
                            @endphp

                            <tr class="return-row">
                                <td>
                                    <strong>{{ $item->book->title }}</strong>
                                    <div class="hint">ISBN: {{ $item->book->isbn ?? '—' }}</div>
                                </td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ $remaining }}</td>
                                <td>
                                    <input type="hidden"
                                           name="items[{{ $index }}][sale_item_id]"
                                           value="{{ $item->id }}">
                                    <input class="quantity"
                                           name="items[{{ $index }}][quantity]"
                                           type="number"
                                           min="0"
                                           max="{{ $remaining }}"
                                           value="0"
                                           data-unit-refund="{{ $unitRefundFils }}"
                                           @disabled($remaining < 1)>
                                </td>
                                <td>{{ number_format($unitRefundFils / 1000, 3) }} د.أ</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="hint">
                الكميات بصفر لن تُرسل. يُحسب الاسترداد حسب صافي الفاتورة بعد الخصم.
            </div>

            <div style="margin-top: 18px;">
                <label for="reason">سبب المرتجع</label>
                <textarea id="reason" name="reason">{{ old('reason') }}</textarea>
            </div>

            <div class="total">
                <span>مبلغ الاسترداد</span>
                <strong id="refund-total">0.000 د.أ</strong>
            </div>

            <div class="actions">
                <button class="button" type="submit">تسجيل المرتجع وإعادة الكمية للمخزون</button>
                <a class="button secondary" href="{{ route('sales.show', $sale) }}">إلغاء</a>
            </div>
        </section>
    </form>
</main>

<script>
    const returnForm = document.getElementById('return-form');
    const quantityInputs = document.querySelectorAll('.quantity');
    const refundTotal = document.getElementById('refund-total');

    function updateRefundTotal() {
        let totalFils = 0;

        quantityInputs.forEach((input) => {
            const quantity = Math.max(0, Number(input.value || 0));
            const unitRefund = Number(input.dataset.unitRefund || 0);
            totalFils += quantity * unitRefund;
        });

        refundTotal.textContent = (totalFils / 1000).toFixed(3) + ' د.أ';
    }

    quantityInputs.forEach((input) => {
        input.addEventListener('input', updateRefundTotal);
    });

    returnForm.addEventListener('submit', (event) => {
        let hasQuantity = false;

        document.querySelectorAll('.return-row').forEach((row) => {
            const quantityInput = row.querySelector('.quantity');
            const idInput = row.querySelector('input[type="hidden"]');

            if (Number(quantityInput.value || 0) > 0) {
                hasQuantity = true;
            } else {
                quantityInput.disabled = true;
                idInput.disabled = true;
            }
        });

        if (!hasQuantity) {
            event.preventDefault();
            alert('أدخل كمية مرتجعة واحدة على الأقل.');
        }
    });

    updateRefundTotal();
</script>
</body>
</html>