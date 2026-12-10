<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 30px 16px;
            background: #f1f4f8;
            color: #172033;
            font-family: Arial, Tahoma, sans-serif;
        }

        .container {
            max-width: 1180px;
            margin: 0 auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 22px;
        }

        h1 {
            margin: 0 0 7px;
            font-size: 28px;
        }

        h2 {
            margin: 0 0 16px;
            font-size: 19px;
        }

        .muted {
            color: #718096;
        }

        .links,
        .footer-links {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
        }

        .footer-links {
            margin-top: 18px;
        }

        .button {
            display: inline-block;
            padding: 10px 14px;
            border: 0;
            border-radius: 8px;
            background: #294eaa;
            color: #fff;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            font: inherit;
        }

        .button.secondary {
            background: #edf1f7;
            color: #24324a;
        }

        .metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .metric,
        .card {
            background: #fff;
            border: 1px solid #dce3ed;
            border-radius: 14px;
            box-shadow: 0 10px 28px rgba(31, 45, 61, .06);
        }

        .metric {
            padding: 18px;
        }

        .metric-label {
            margin-bottom: 9px;
            color: #718096;
            font-size: 14px;
        }

        .metric-value {
            font-size: 24px;
            font-weight: bold;
        }

        .card {
            margin-bottom: 18px;
            padding: 20px;
        }

        .tables {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .purchase-orders-card { grid-column: 1 / -1; }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 560px;
        }

        th,
        td {
            padding: 11px 12px;
            border-bottom: 1px solid #e7ecf2;
            text-align: right;
            white-space: nowrap;
        }

        th {
            background: #f7f9fc;
            color: #53627a;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        .empty {
            padding: 22px;
            text-align: center;
            color: #718096;
        }

        .number {
            font-weight: 600;
        }

        .trend-list { display: grid; gap: 13px; }

        .trend-row {
            display: grid;
            grid-template-columns: 100px minmax(0, 1fr) 150px;
            align-items: center;
            gap: 14px;
        }

        .trend-track {
            height: 11px;
            overflow: hidden;
            border-radius: 99px;
            background: #e8edf5;
        }

        .trend-fill {
            height: 100%;
            border-radius: inherit;
            background: #294eaa;
        }

        .trend-refund { margin-top: 4px; font-size: 12px; }

        @media (max-width: 600px) {
            .trend-row { grid-template-columns: 1fr auto; gap: 8px; }
            .trend-visual { grid-column: 1 / -1; grid-row: 2; }
        }

        @media (max-width: 950px) {
            .metrics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .tables {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            body {
                padding: 20px 10px;
            }

            .header {
                align-items: flex-start;
                flex-direction: column;
            }

            .metrics {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>لوحة التحكم</h1>
            <div class="muted">ملخص أداء BookShelf ERP — {{ $today }}</div>
        </div>

        <nav class="links">
            <a class="button" href="{{ route('sales.create') }}">تسجيل بيع</a>
            <a class="button secondary" href="{{ route('sales.index') }}">المبيعات</a>
            <a class="button secondary" href="{{ route('inventory.index') }}">المخزون</a>
            <a class="button secondary" href="{{ route('reports.inventory') }}">تقرير المخزون</a>
            <a class="button secondary" href="{{ route('password.edit') }}">تغيير كلمة المرور</a>
        </nav>
    </header>

    <section class="metrics">
        <div class="metric">
            <div class="metric-label">عمليات البيع اليوم</div>
            <div class="metric-value">{{ number_format($metrics['sales_count_today']) }}</div>
        </div>

        <div class="metric">
            <div class="metric-label">مبيعات اليوم بعد الخصم</div>
            <div class="metric-value">
                {{ number_format($metrics['sales_total_today_fils'] / 1000, 3) }} د.أ
            </div>
        </div>

        <div class="metric">
            <div class="metric-label">استردادات اليوم</div>
            <div class="metric-value">
                {{ number_format($metrics['refund_total_today_fils'] / 1000, 3) }} د.أ
            </div>
        </div>

        <div class="metric">
            <div class="metric-label">صافي اليوم بعد الاستردادات</div>
            <div class="metric-value">
                {{ number_format($metrics['net_total_today_fils'] / 1000, 3) }} د.أ
            </div>
        </div>

        <div class="metric">
            <div class="metric-label">الكتب النشطة</div>
            <div class="metric-value">{{ number_format($metrics['active_books']) }}</div>
        </div>

        <div class="metric">
            <div class="metric-label">الفروع</div>
            <div class="metric-value">{{ number_format($metrics['branches']) }}</div>
        </div>

        <div class="metric">
            <div class="metric-label">أوامر الشراء المفتوحة</div>
            <div class="metric-value">{{ number_format($metrics['open_purchase_orders']) }}</div>
        </div>

        <div class="metric">
            <div class="metric-label">أوامر شراء متأخرة</div>
            <div class="metric-value">{{ number_format($metrics['overdue_purchase_orders']) }}</div>
        </div>

        <div class="metric">
            <div class="metric-label">وصول مشتريات خلال 7 أيام</div>
            <div class="metric-value">{{ number_format($metrics['upcoming_purchase_orders']) }}</div>
        </div>

        <div class="metric">
            <div class="metric-label">كتب عند حد إعادة الطلب أو أقل</div>
            <div class="metric-value">{{ number_format($metrics['low_stock_count']) }}</div>
        </div>
    </section>

    <section class="card">
        <h2>مبيعات واستردادات آخر 7 أيام</h2>
        <p class="muted">قيمة المبيعات المكتملة لكل يوم، مع مبالغ الاسترداد المسجلة في اليوم نفسه.</p>

        <div class="trend-list">
            @foreach ($weeklySalesTrend as $day)
                @php
                    $salesPercent = min(100, (int) round(
                        $day['sales_total_fils'] / $weeklyMaxSalesFils * 100
                    ));
                @endphp
                <div class="trend-row">
                    <strong>{{ $day['date'] }}</strong>
                    <div class="trend-visual">
                        <div
                            class="trend-track"
                            role="progressbar"
                            aria-label="مبيعات {{ $day['date'] }}"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="{{ $salesPercent }}"
                        >
                            <div class="trend-fill" style="width: {{ $salesPercent }}%"></div>
                        </div>
                        <div class="trend-refund muted">
                            الاستردادات: {{ number_format($day['refund_total_fils'] / 1000, 3) }} د.أ
                        </div>
                    </div>
                    <strong>{{ number_format($day['sales_total_fils'] / 1000, 3) }} د.أ</strong>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card">
        <h2>مبيعات اليوم حسب طريقة الدفع</h2>
        <p class="muted">المبالغ هنا قبل احتساب الاستردادات، وهي معروضة في ملخص اليوم أعلاه.</p>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>طريقة الدفع</th>
                        <th>عدد العمليات</th>
                        <th>إجمالي المبيعات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (['cash' => 'نقدًا', 'card' => 'بطاقة', 'transfer' => 'تحويل'] as $method => $label)
                        @php($paymentSummary = $salesByPaymentMethod->get($method))
                        <tr>
                            <td>{{ $label }}</td>
                            <td>{{ number_format($paymentSummary->transaction_count ?? 0) }}</td>
                            <td class="number">
                                {{ number_format(($paymentSummary->total_fils ?? 0) / 1000, 3) }} د.أ
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2>تنبيهات المخزون المنخفض</h2>

        @if ($lowStockAlerts->isEmpty())
            <p class="muted">لا توجد كتب عند حد إعادة الطلب أو أقل.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>الكتاب</th>
                            <th>الفرع</th>
                            <th>الرصيد الحالي</th>
                            <th>حد إعادة الطلب</th>
                            <th>الحالة</th>
                            @if (auth()->user()->role === 'admin')
                                <th>إجراء</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lowStockAlerts as $alert)
                            <tr>
                                <td>{{ $alert->book->title }}</td>
                                <td>{{ $alert->branch->name }}</td>
                                <td>{{ number_format($alert->current_quantity) }}</td>
                                <td>{{ number_format($alert->minimum_quantity) }}</td>
                                <td>إعادة طلب مطلوبة</td>
                                @if (auth()->user()->role === 'admin')
                                    <td>
                                        <a href="{{ route('purchase-orders.index', [
                                            'branch_id' => $alert->branch_id,
                                            'suggested_book_id' => $alert->book_id,
                                            'suggested_quantity' => max(1, $alert->minimum_quantity - $alert->current_quantity + 1),
                                        ]) }}">
                                            إنشاء أمر شراء مقترح
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="tables">
        <section class="card">
            <h2>أحدث عمليات البيع</h2>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>رقم البيع</th>
                            <th>الفرع</th>
                            <th>التاريخ</th>
                            <th>الإجمالي</th>
                            <th>الفاتورة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentSales as $sale)
                            <tr>
                                <td class="number">{{ $sale->sale_number }}</td>
                                <td>{{ $sale->branch->name }}</td>
                                <td>{{ $sale->sold_at->format('Y-m-d H:i') }}</td>
                                <td class="number">
                                    {{ number_format($sale->total_fils / 1000, 3) }} د.أ
                                </td>
                                <td>
                                    <a href="{{ route('sales.show', $sale) }}">عرض</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty">لا توجد مبيعات مسجلة حتى الآن.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h2>أحدث المرتجعات</h2>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>رقم المرتجع</th>
                            <th>رقم البيع</th>
                            <th>التاريخ</th>
                            <th>الاسترداد</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentReturns as $return)
                            <tr>
                                <td class="number">{{ $return->return_number }}</td>
                                <td>{{ $return->sale->sale_number }}</td>
                                <td>{{ $return->returned_at->format('Y-m-d H:i') }}</td>
                                <td class="number">
                                    {{ number_format($return->refund_total_fils / 1000, 3) }} د.أ
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty">لا توجد مرتجعات مسجلة اليوم.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    @if (auth()->user()->role === 'admin')
        <section class="card">
            <h2>أوامر شراء تجاوزت موعد الوصول</h2>

            @if ($overduePurchaseOrders->isEmpty())
                <p class="muted">لا توجد أوامر معتمدة متأخرة عن موعد وصولها.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>رقم الطلب</th>
                                <th>المورد</th>
                                <th>الفرع</th>
                                <th>موعد الوصول</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($overduePurchaseOrders as $purchaseOrder)
                                <tr>
                                    <td class="number">{{ $purchaseOrder->order_number }}</td>
                                    <td>{{ $purchaseOrder->supplier->name }}</td>
                                    <td>{{ $purchaseOrder->branch->name }}</td>
                                    <td>{{ $purchaseOrder->expected_at->format('Y-m-d') }}</td>
                                    <td>
                                        <a href="{{ route('purchase-orders.receiving.show', $purchaseOrder->order_number) }}">
                                            تسجيل الاستلام
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <h2>أوامر شراء متوقع وصولها خلال 7 أيام</h2>

            @if ($upcomingPurchaseOrders->isEmpty())
                <p class="muted">لا توجد أوامر معتمدة متوقع وصولها خلال الأيام السبعة القادمة.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>رقم الطلب</th>
                                <th>المورد</th>
                                <th>الفرع</th>
                                <th>موعد الوصول</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($upcomingPurchaseOrders as $purchaseOrder)
                                <tr>
                                    <td class="number">{{ $purchaseOrder->order_number }}</td>
                                    <td>{{ $purchaseOrder->supplier->name }}</td>
                                    <td>{{ $purchaseOrder->branch->name }}</td>
                                    <td>{{ $purchaseOrder->expected_at->format('Y-m-d') }}</td>
                                    <td>
                                        <a href="{{ route('purchase-orders.receiving.show', $purchaseOrder->order_number) }}">
                                            تسجيل الاستلام
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card purchase-orders-card">
            <h2>أحدث أوامر الشراء</h2>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>رقم الطلب</th>
                            <th>المورد</th>
                            <th>الفرع</th>
                            <th>تاريخ الطلب</th>
                            <th>الحالة</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentPurchaseOrders as $purchaseOrder)
                            <tr>
                                <td class="number">
                                    <a href="{{ route('purchase-orders.print', $purchaseOrder) }}">
                                        {{ $purchaseOrder->order_number }}
                                    </a>
                                </td>
                                <td>{{ $purchaseOrder->supplier->name }}</td>
                                <td>{{ $purchaseOrder->branch->name }}</td>
                                <td>{{ $purchaseOrder->ordered_at->format('Y-m-d') }}</td>
                                <td>
                                    @switch($purchaseOrder->status)
                                        @case('draft') مسودة @break
                                        @case('approved') معتمد @break
                                        @case('received') مستلم @break
                                        @case('closed') مغلق @break
                                        @case('cancelled') ملغى @break
                                        @default {{ $purchaseOrder->status }}
                                    @endswitch
                                </td>
                                <td>
                                    @if ($purchaseOrder->status === 'approved')
                                        <a href="{{ route('purchase-orders.receiving.show', $purchaseOrder->order_number) }}">
                                            تسجيل الاستلام
                                        </a>
                                    @else
                                        <a href="{{ route('purchase-orders.print', $purchaseOrder) }}">عرض الطلب</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">لا توجد أوامر شراء مسجلة حتى الآن.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <nav class="footer-links">
        <a class="button secondary" href="{{ route('reports.sales-returns') }}">تقرير المرتجعات</a>
        @if (auth()->user()->role === 'admin')
            <a class="button secondary" href="{{ route('reports.sales') }}">تقرير المبيعات</a>
            <a class="button secondary" href="{{ route('reports.purchase-orders') }}">تقرير أوامر الشراء</a>
            <a class="button secondary" href="{{ route('reports.suppliers') }}">تقرير الموردين</a>
            <a class="button secondary" href="{{ route('purchase-orders.index') }}">أوامر الشراء</a>
            <a class="button secondary" href="{{ route('suppliers.index') }}">الموردون</a>
            <a class="button secondary" href="{{ route('users.index') }}">المستخدمون</a>
            <a class="button secondary" href="{{ route('branches.index') }}">إدارة الفروع</a>
        @endif

        <a class="button secondary" href="{{ route('books.index') }}">فهرس الكتب</a>

        <form method="POST" action="{{ route('logout') }}" style="display: inline; margin: 0;">
            @csrf
            <button type="submit" class="button secondary">
                تسجيل الخروج
            </button>
        </form>
    </nav>
</main>
</body>
</html>
