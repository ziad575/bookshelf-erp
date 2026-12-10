<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المورد {{ $supplier->name }} | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 28px 16px; background: #f3f5f8; color: #172033; font-family: "Segoe UI", Tahoma, Arial, sans-serif; }
        .container { width: min(1120px, 100%); margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 14px; margin-bottom: 20px; }
        h1 { margin: 0 0 6px; font-size: 27px; }
        h2 { margin: 0 0 16px; font-size: 19px; }
        .muted { color: #718096; }
        .card { margin-bottom: 16px; padding: 20px; background: #fff; border: 1px solid #dce3ed; border-radius: 14px; box-shadow: 0 10px 28px rgba(31, 45, 61, .06); }
        .button { display: inline-block; padding: 9px 13px; border: 0; border-radius: 8px; background: #2449a3; color: #fff; text-decoration: none; cursor: pointer; font: inherit; }
        .button.secondary { background: #edf1f7; color: #26344d; }
        .button.small { padding: 6px 9px; font-size: 13px; }
        .badges, .actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .status { display: inline-block; padding: 4px 9px; border-radius: 999px; background: #edf1f7; color: #364152; font-size: 13px; }
        .status.active { background: #e7f7ec; color: #18743a; }
        .status.inactive { background: #fee9e7; color: #b42318; }
        .contacts, .stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        .contact, .stat { padding: 14px; border: 1px solid #dce3ed; border-radius: 10px; overflow-wrap: anywhere; }
        .label { display: block; margin-bottom: 6px; color: #718096; font-size: 13px; }
        .stat strong { font-size: 21px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 760px; }
        th, td { padding: 11px 9px; border-bottom: 1px solid #e2e8f0; text-align: right; vertical-align: middle; }
        th { background: #f7f9fc; color: #526078; font-size: 13px; }
        .details-row td { background: #fbfcfe; }
        details summary { color: #2449a3; cursor: pointer; }
        .empty { padding: 24px; text-align: center; color: #718096; }
        .pagination { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 16px; }
        .pagination a { color: #2449a3; text-decoration: none; }
        @media (max-width: 760px) {
            .header { align-items: flex-start; flex-direction: column; }
            .contacts, .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .card { padding: 15px; }
        }
        @media (max-width: 420px) { .contacts, .stats { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>{{ $supplier->name }}</h1>
            <div class="badges">
                <span class="status {{ $supplier->is_active ? 'active' : 'inactive' }}">
                    {{ $supplier->is_active ? 'مورد نشط' : 'مورد متوقف' }}
                </span>
                <span class="muted">ملف المورد وسجل أوامر الشراء</span>
            </div>
        </div>
        <div class="actions">
            <a class="button" href="{{ route('suppliers.edit', $supplier) }}">تعديل البيانات</a>
            <a class="button secondary" href="{{ route('suppliers.index') }}">العودة للموردين</a>
        </div>
    </header>

    <section class="card">
        <h2>معلومات التواصل</h2>
        <div class="contacts">
            <div class="contact"><span class="label">الشخص المسؤول</span>{{ $supplier->contact_name ?: 'غير محدد' }}</div>
            <div class="contact"><span class="label">الهاتف</span>{{ $supplier->phone ?: 'غير محدد' }}</div>
            <div class="contact"><span class="label">البريد الإلكتروني</span>{{ $supplier->email ?: 'غير محدد' }}</div>
            <div class="contact"><span class="label">العنوان</span>{{ $supplier->address ?: 'غير محدد' }}</div>
        </div>
    </section>

    <section class="card">
        <h2>ملخص التعاملات</h2>
        <div class="stats">
            <div class="stat"><span class="label">عدد أوامر الشراء</span><strong>{{ $supplier->purchase_orders_count }}</strong></div>
            <div class="stat"><span class="label">قيمة البنود المطلوبة</span><strong>{{ number_format($totalAmountFils / 1000, 3) }} د.أ</strong></div>
            <div class="stat"><span class="label">طلبات مسودة / معتمدة</span><strong>{{ $supplier->draft_orders_count }} / {{ $supplier->approved_orders_count }}</strong></div>
            <div class="stat"><span class="label">طلبات مستلمة / مغلقة</span><strong>{{ $supplier->received_orders_count }} / {{ $supplier->closed_orders_count }}</strong></div>
            <div class="stat"><span class="label">طلبات ملغاة</span><strong>{{ $supplier->cancelled_orders_count }}</strong></div>
        </div>
    </section>

    <section class="card">
        <h2>أوامر الشراء</h2>
        @if ($purchaseOrders->isEmpty())
            <div class="empty">لا توجد أوامر شراء مسجلة لهذا المورد.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>رقم الطلب</th>
                            <th>الفرع</th>
                            <th>تاريخ الطلب</th>
                            <th>الوصول المتوقع</th>
                            <th>عدد البنود</th>
                            <th>الإجمالي</th>
                            <th>الحالة والإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($purchaseOrders as $purchaseOrder)
                        @php
                            $statusLabels = [
                                'draft' => 'مسودة',
                                'approved' => 'معتمد',
                                'received' => 'مستلم',
                                'closed' => 'مغلق',
                                'cancelled' => 'ملغى',
                            ];
                            $orderTotalFils = $purchaseOrder->items->sum(
                                fn ($item) => (int) $item->quantity_ordered * (int) $item->unit_cost_fils
                            );
                        @endphp
                        <tr>
                            <td><strong>{{ $purchaseOrder->order_number }}</strong></td>
                            <td>{{ $purchaseOrder->branch->name }}</td>
                            <td>{{ $purchaseOrder->ordered_at->format('Y-m-d') }}</td>
                            <td>{{ $purchaseOrder->expected_at?->format('Y-m-d') ?: '—' }}</td>
                            <td>{{ $purchaseOrder->items_count }}</td>
                            <td>{{ number_format($orderTotalFils / 1000, 3) }} د.أ</td>
                            <td>
                                <div class="actions">
                                    <span class="status">{{ $statusLabels[$purchaseOrder->status] ?? $purchaseOrder->status }}</span>
                                    <a class="button secondary small" href="{{ route('purchase-orders.print', $purchaseOrder) }}" target="_blank" rel="noopener">طباعة</a>
                                    @if ($purchaseOrder->status === \App\Models\PurchaseOrder::STATUS_APPROVED)
                                        <a class="button small" href="{{ route('purchase-orders.receiving.show', $purchaseOrder) }}">استلام</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        <tr class="details-row">
                            <td colspan="7">
                                <details>
                                    <summary>عرض بنود الطلب</summary>
                                    <div class="table-wrap" style="margin-top: 10px;">
                                        <table>
                                            <thead><tr><th>الكتاب</th><th>المطلوب</th><th>المستلم</th><th>تكلفة الوحدة</th><th>الإجمالي</th></tr></thead>
                                            <tbody>
                                            @foreach ($purchaseOrder->items as $item)
                                                <tr>
                                                    <td>{{ $item->book->title }}</td>
                                                    <td>{{ $item->quantity_ordered }}</td>
                                                    <td>{{ $item->quantity_received }}</td>
                                                    <td>{{ number_format($item->unit_cost_fils / 1000, 3) }} د.أ</td>
                                                    <td>{{ number_format(($item->quantity_ordered * $item->unit_cost_fils) / 1000, 3) }} د.أ</td>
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
                <nav class="pagination" aria-label="صفحات أوامر الشراء">
                    @if ($purchaseOrders->onFirstPage())
                        <span class="muted">السابق</span>
                    @else
                        <a href="{{ $purchaseOrders->previousPageUrl() }}">السابق</a>
                    @endif
                    <span>صفحة {{ $purchaseOrders->currentPage() }} من {{ $purchaseOrders->lastPage() }}</span>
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
