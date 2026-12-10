<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استلام أمر شراء | BookShelf ERP</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f3f5f8;
            color: #172033;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }

        .container {
            width: min(1000px, calc(100% - 32px));
            margin: 36px auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 16px;
            margin-bottom: 22px;
        }

        h1 { margin: 0 0 8px; font-size: 28px; }
        h2 { margin: 0 0 16px; font-size: 19px; }
        .subtitle { margin: 0; color: #657089; }

        .card {
            margin-bottom: 20px;
            padding: 20px;
            background: #fff;
            border: 1px solid #e1e6ee;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgb(23 32 51 / 5%);
        }

        .success, .error-box {
            margin-bottom: 16px;
            padding: 12px 15px;
            border-radius: 8px;
        }

        .success {
            border: 1px solid #9bd4ad;
            background: #effaf2;
            color: #176b32;
        }

        .error-box {
            border: 1px solid #f3b8b2;
            background: #fff2f0;
            color: #8f1d14;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px 20px;
        }

        .summary div { padding: 8px 0; }
        .label { display: block; color: #657089; font-size: 13px; }
        .value { display: block; margin-top: 4px; font-weight: 600; }

        .receipt-progress { margin-bottom: 18px; }
        .receipt-totals {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }
        .receipt-total {
            padding: 12px;
            border: 1px solid #e1e6ee;
            border-radius: 9px;
            background: #fbfcfe;
        }
        .progress-track {
            height: 10px;
            overflow: hidden;
            border-radius: 99px;
            background: #e8edf5;
        }
        .progress-fill {
            height: 100%;
            border-radius: inherit;
            background: #2449a3;
        }
        .progress-caption {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 7px;
        }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: right;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #edf0f4;
            vertical-align: middle;
        }

        th {
            background: #f8f9fb;
            color: #566177;
            font-size: 13px;
            white-space: nowrap;
        }

        input {
            width: 120px;
            min-height: 40px;
            padding: 8px 10px;
            border: 1px solid #ccd4e0;
            border-radius: 8px;
            font: inherit;
        }

        .note-input {
            width: min(520px, 100%);
            margin: 8px 0 16px;
        }

        .button {
            display: inline-block;
            padding: 10px 15px;
            border: 0;
            border-radius: 8px;
            background: #2449a3;
            color: #fff;
            font: inherit;
            text-decoration: none;
            cursor: pointer;
        }

        .button.secondary {
            background: #edf1f7;
            color: #26344d;
        }

        .button.close {
            background: #176b32;
        }

        .button[disabled] {
            background: #9aa5b7;
            cursor: not-allowed;
        }

        .muted { color: #778197; font-size: 12px; }
        .error { margin: 6px 0 0; color: #b42318; font-size: 13px; }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
        }

        @media (max-width: 650px) {
            .header { display: block; }
            .header .button { margin-top: 12px; }
            .summary { grid-template-columns: 1fr; }
            .receipt-totals { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <main class="container">
        <header class="header">
            <div>
                <h1>استلام أمر شراء</h1>
                <p class="subtitle">{{ $purchaseOrder->order_number }}</p>
            </div>

            <a class="button secondary" href="{{ route('purchase-orders.index') }}">
                العودة إلى أوامر الشراء
            </a>
        </header>

        @if (session('success'))
            <div class="success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="error-box">
                <strong>تعذر تسجيل الاستلام:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="card">
            <h2>معلومات الطلب</h2>

            <div class="summary">
                <div>
                    <span class="label">المورد</span>
                    <span class="value">{{ $purchaseOrder->supplier->name }}</span>
                </div>

                <div>
                    <span class="label">الفرع المستلم</span>
                    <span class="value">{{ $purchaseOrder->branch->name }}</span>
                </div>

                <div>
                    <span class="label">تاريخ الطلب</span>
                    <span class="value">{{ $purchaseOrder->ordered_at->format('Y-m-d') }}</span>
                </div>

                <div>
                    <span class="label">الحالة</span>
                    <span class="value">
                        @switch($purchaseOrder->status)
                            @case('draft')
                                مسودة
                                @break
                            @case('approved')
                                معتمد
                                @break
                            @case('received')
                                مستلم
                                @break
                            @case('closed')
                                مغلق
                                @break
                            @case('cancelled')
                                ملغى
                                @break
                            @default
                                {{ $purchaseOrder->status }}
                        @endswitch
                    </span>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>بنود الطلب والكميات المستلمة</h2>

            @php
                $totalOrderedUnits = $purchaseOrder->items->sum('quantity_ordered');
                $totalReceivedUnits = $purchaseOrder->items->sum('quantity_received');
                $totalRemainingUnits = max(0, $totalOrderedUnits - $totalReceivedUnits);
                $receiptProgressPercent = $totalOrderedUnits > 0
                    ? min(100, (int) round($totalReceivedUnits / $totalOrderedUnits * 100))
                    : 0;
            @endphp

            <div class="receipt-progress" aria-label="تقدم الاستلام">
                <div class="receipt-totals">
                    <div class="receipt-total">
                        <span class="label">إجمالي الكمية المطلوبة</span>
                        <strong class="value">{{ number_format($totalOrderedUnits) }}</strong>
                    </div>
                    <div class="receipt-total">
                        <span class="label">إجمالي الكمية المستلمة</span>
                        <strong class="value">{{ number_format($totalReceivedUnits) }}</strong>
                    </div>
                    <div class="receipt-total">
                        <span class="label">إجمالي الكمية المتبقية</span>
                        <strong class="value">{{ number_format($totalRemainingUnits) }}</strong>
                    </div>
                </div>
                <div
                    class="progress-track"
                    role="progressbar"
                    aria-label="نسبة الاستلام"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="{{ $receiptProgressPercent }}"
                >
                    <div class="progress-fill" style="width: {{ $receiptProgressPercent }}%"></div>
                </div>
                <div class="progress-caption muted">
                    <span>نسبة الاستلام</span>
                    <strong>{{ $receiptProgressPercent }}%</strong>
                </div>
            </div>

            <form
                method="POST"
                action="{{ route('purchase-orders.receiving.store', $purchaseOrder) }}"
            >
                @csrf

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>الكتاب</th>
                                <th>المطلوب</th>
                                <th>استُلم سابقًا</th>
                                <th>المتبقي</th>
                                <th>استلام الآن</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($purchaseOrder->items as $item)
                                @php
                                    $remaining = max(
                                        0,
                                        (int) $item->quantity_ordered
                                            - (int) $item->quantity_received
                                    );
                                @endphp

                                <tr>
                                    <td>
                                        {{ $item->book->title }}

                                        @if ($item->book->isbn)
                                            <div class="muted">
                                                ISBN: {{ $item->book->isbn }}
                                            </div>
                                        @endif
                                    </td>

                                    <td>{{ $item->quantity_ordered }}</td>
                                    <td>{{ $item->quantity_received }}</td>
                                    <td>{{ $remaining }}</td>

                                    <td>
                                        <input
                                            name="received_quantities[{{ $item->id }}]"
                                            type="number"
                                            min="0"
                                            max="{{ $remaining }}"
                                            value="{{ old('received_quantities.' . $item->id, $remaining) }}"
                                            required
                                            @disabled($purchaseOrder->status !== 'approved')
                                        >

                                        @error('received_quantities.' . $item->id)
                                            <p class="error">{{ $message }}</p>
                                        @enderror
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">لا توجد بنود في أمر الشراء.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <p class="muted">
                    أدخل الكمية التي وصلت فعلًا لكل بند، واكتب 0 للبنود التي لم تصل.
                </p>

                @if ($purchaseOrder->status === 'approved')
                    <label for="receipt_note">ملاحظة الاستلام *</label>
                    <input
                        class="note-input"
                        id="receipt_note"
                        name="receipt_note"
                        type="text"
                        maxlength="1000"
                        value="{{ old('receipt_note') }}"
                        required
                    >

                    @error('receipt_note')
                        <p class="error">{{ $message }}</p>
                    @enderror

                    <div class="actions">
                        <button class="button" type="submit">تسجيل الاستلام</button>
                    </div>
                @elseif ($purchaseOrder->status === 'draft')
                    <p class="muted">
                        اعتمد الطلب من صفحة أوامر الشراء قبل تسجيل استلامه.
                    </p>
                    <button class="button" type="button" disabled>تسجيل الاستلام</button>
                @elseif ($purchaseOrder->status === 'received')
                    <div class="success">
                        اكتمل استلام جميع بنود هذا الطلب. يمكنك الآن إغلاقه.
                    </div>
                @elseif ($purchaseOrder->status === 'cancelled')
                    <p class="muted">تم إلغاء هذا الطلب، ولا يمكن تسجيل استلامات له.</p>
                @else
                    <p class="muted">هذا الطلب مغلق ولا يمكن تسجيل استلامات إضافية.</p>
                @endif
            </form>

            @if ($purchaseOrder->status === 'received')
                <form
                    class="actions"
                    method="POST"
                    action="{{ route('purchase-orders.close', $purchaseOrder) }}"
                    onsubmit="return confirm('هل تريد إغلاق أمر الشراء؟')"
                >
                    @csrf
                    @method('PATCH')

                    <button class="button close" type="submit">إغلاق الطلب</button>
                </form>
            @endif
        </section>

        <section class="card">
            <div class="header">
                <h2>سجل الاستلامات</h2>
                @if ($receipts->isNotEmpty())
                    <a
                        class="button secondary"
                        href="{{ route('purchase-orders.receiving.export', $purchaseOrder) }}"
                    >تنزيل CSV</a>
                @endif
            </div>

            @if ($receipts->isEmpty())
                <p class="muted">لم تُسجل أي استلامات لهذا الطلب بعد.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>التاريخ والوقت</th>
                                <th>الكتاب</th>
                                <th>الكمية المستلمة</th>
                                <th>المستخدم</th>
                                <th>الملاحظة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($receipts as $receipt)
                                <tr>
                                    <td>{{ $receipt->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                    <td>{{ $receipt->book->title }}</td>
                                    <td>{{ $receipt->quantity_change }}</td>
                                    <td>{{ $receipt->createdBy?->name ?? 'غير مسجل' }}</td>
                                    <td>{{ $receipt->note ?: '—' }}</td>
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
