<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>أوامر الشراء | BookShelf ERP</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f3f5f8;
            color: #172033;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }

        .container {
            width: min(1180px, calc(100% - 32px));
            margin: 36px auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 16px;
            margin-bottom: 22px;
        }

        h1 { margin: 0 0 8px; font-size: 29px; }
        h2 { margin: 0 0 16px; font-size: 19px; }
        h3 { margin: 14px 0 8px; font-size: 16px; }
        .subtitle { margin: 0; color: #657089; }

        .card {
            margin-bottom: 20px;
            padding: 20px;
            background: #fff;
            border: 1px solid #e1e6ee;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgb(23 32 51 / 5%);
        }

        .success, .error-box, .suggestion-box {
            margin-bottom: 16px;
            padding: 12px 15px;
            border-radius: 8px;
        }

        .success, .suggestion-box {
            border: 1px solid #9bd4ad;
            background: #effaf2;
            color: #176b32;
        }

        .error-box {
            border: 1px solid #f3b8b2;
            background: #fff2f0;
            color: #8f1d14;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .field { margin-bottom: 15px; }
        .field.full { grid-column: 1 / -1; }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
        }

        input, select, textarea {
            width: 100%;
            min-height: 42px;
            padding: 9px 11px;
            border: 1px solid #ccd4e0;
            border-radius: 8px;
            background: #fff;
            color: #172033;
            font: inherit;
        }

        textarea { min-height: 75px; resize: vertical; }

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

        .button.secondary { background: #edf1f7; color: #26344d; }
        .button.approve { background: #176b32; }
        .button.receive { background: #176b32; }

        .toolbar {
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
        }

        .toolbar .search-input {
            flex: 1 1 280px;
            width: auto;
            min-width: 220px;
        }

        .toolbar select {
            flex: 0 0 150px;
            width: 150px;
        }

        @media (max-width: 720px) {
            .toolbar { flex-wrap: wrap; }

            .toolbar .search-input {
                flex: 1 1 100%;
                width: 100%;
            }

            .toolbar select {
                flex: 1 1 180px;
                width: auto;
            }
        }

        .line-items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .line-items th, .line-items td {
            padding: 8px;
            border-bottom: 1px solid #edf0f4;
            text-align: right;
            vertical-align: top;
        }

        .line-items th { color: #566177; font-size: 13px; }
        .line-items input, .line-items select { min-width: 110px; }

        .remove-row {
            min-height: 40px;
            padding: 8px 11px;
            border: 0;
            border-radius: 7px;
            background: #fff0ef;
            color: #a1261c;
            cursor: pointer;
        }

        .muted { color: #778197; font-size: 12px; }
        .error { margin: 6px 0 0; color: #b42318; font-size: 13px; }
        .empty { padding: 22px 0; color: #657089; text-align: center; }
        .table-wrap { overflow-x: auto; }

        .orders {
            width: 100%;
            border-collapse: collapse;
            text-align: right;
        }

        .orders th, .orders td {
            padding: 12px 13px;
            border-bottom: 1px solid #edf0f4;
            vertical-align: top;
        }

        .orders th {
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
        }

        .overdue {
            display: inline-block;
            margin-right: 5px;
            color: #b42318;
            font-size: 12px;
            font-weight: 700;
        }

        .row-actions form {
            display: inline-block;
            margin: 7px 0 0;
        }

        .row-actions .button {
            margin: 4px 2px 0;
        }

        .details-row td { background: #fbfcfe; }
        .details summary { color: #2449a3; cursor: pointer; }
        .details-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .details-table th, .details-table td { padding: 8px; border-bottom: 1px solid #edf0f4; text-align: right; }

        .pagination {
            display: flex;
            justify-content: space-between;
            padding-top: 16px;
        }

        .pagination a { color: #2449a3; text-decoration: none; }

        @media (max-width: 720px) {
            .header { display: block; }
            .grid { grid-template-columns: 1fr; }
            .field.full { grid-column: auto; }
        }
    </style>
</head>
<body>
    @php
        $defaultItems = $editingOrder !== null
            ? $editingOrder->items->map(fn ($item) => [
                'book_id' => $item->book_id,
                'quantity_ordered' => $item->quantity_ordered,
                'unit_cost_jod' => number_format($item->unit_cost_fils / 1000, 3, '.', ''),
            ])->all()
            : [
                $suggestedItem ?? [
                    'book_id' => '',
                    'quantity_ordered' => '',
                    'unit_cost_jod' => '',
                ],
            ];

        $oldItems = old('items', $defaultItems);

        $statusLabels = [
            'draft' => 'مسودة',
            'approved' => 'معتمد',
            'received' => 'مستلم',
            'closed' => 'مغلق',
            'cancelled' => 'ملغى',
        ];
    @endphp

    <main class="container">
        <header class="header">
            <div>
                <h1>أوامر الشراء</h1>
                <p class="subtitle">أنشئ مسودة طلب توريد، راجع البنود، ثم اعتمدها.</p>
            </div>

            <div>
                <a class="button secondary" href="{{ route('suppliers.index') }}">الموردون</a>
                <a class="button secondary" href="{{ route('inventory.index') }}">المخزون</a>
            </div>
        </header>

        @if (session('success'))
            <div class="success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="error-box">
                <strong>يرجى مراجعة البيانات:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="card">
            <h2>{{ $editingOrder ? 'تعديل مسودة '.$editingOrder->order_number : 'إنشاء أمر شراء كمسودة' }}</h2>

            @if ($suppliers->isEmpty() || $branches->isEmpty() || $books->isEmpty())
                <p class="empty">يلزم وجود مورد نشط وفرع نشط وكتاب نشط قبل إنشاء الطلب.</p>
            @else
                <form method="POST" action="{{ $editingOrder ? route('purchase-orders.update', $editingOrder) : route('purchase-orders.store') }}">
                    @csrf
                    @if ($editingOrder)
                        @method('PUT')
                    @endif

                    @if ($suggestedItem)
                        <div class="suggestion-box">
                            تم تجهيز بند من اقتراح المخزون. اختر المورد وراجع الكمية والتكلفة قبل حفظ المسودة.
                        </div>
                    @endif

                    <div class="grid">
                        <div class="field">
                            <label for="supplier_id">المورد *</label>
                            <select id="supplier_id" name="supplier_id" required>
                                <option value="">اختر المورد</option>
                                @foreach ($suppliers as $supplier)
                                    <option
                                        value="{{ $supplier->id }}"
                                        @selected((string) old('supplier_id', $editingOrder?->supplier_id) === (string) $supplier->id)
                                    >
                                        {{ $supplier->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="branch_id">الفرع المستلم *</label>
                            <select id="branch_id" name="branch_id" required>
                                <option value="">اختر الفرع</option>
                                @foreach ($branches as $branch)
                                    <option
                                        value="{{ $branch->id }}"
                                        @selected((string) old('branch_id', $editingOrder?->branch_id ?? $prefillBranchId) === (string) $branch->id)
                                    >
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="ordered_at">تاريخ الطلب *</label>
                            <input
                                id="ordered_at"
                                name="ordered_at"
                                type="date"
                                value="{{ old('ordered_at', $editingOrder?->ordered_at?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                                required
                            >
                        </div>

                        <div class="field">
                            <label for="expected_at">تاريخ الوصول المتوقع</label>
                            <input
                                id="expected_at"
                                name="expected_at"
                                type="date"
                                value="{{ old('expected_at', $editingOrder?->expected_at?->format('Y-m-d')) }}"
                            >
                        </div>

                        <div class="field full">
                            <label for="notes">ملاحظات</label>
                            <textarea id="notes" name="notes" maxlength="2000">{{ old('notes', $editingOrder?->notes) }}</textarea>
                        </div>
                    </div>

                    <h2>بنود الطلب</h2>

                    <div class="table-wrap">
                        <table class="line-items">
                            <thead>
                                <tr>
                                    <th>الكتاب</th>
                                    <th>الكمية المطلوبة</th>
                                    <th>تكلفة الوحدة بالدينار</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="items-body">
                                @foreach ($oldItems as $index => $oldItem)
                                    <tr class="item-row">
                                        <td>
                                            <select name="items[{{ $index }}][book_id]" required>
                                                <option value="">اختر كتابًا</option>
                                                @foreach ($books as $book)
                                                    <option
                                                        value="{{ $book->id }}"
                                                        @selected((string) ($oldItem['book_id'] ?? '') === (string) $book->id)
                                                    >
                                                        {{ $book->title }}@if ($book->isbn) - {{ $book->isbn }}@endif
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input
                                                name="items[{{ $index }}][quantity_ordered]"
                                                type="number"
                                                min="1"
                                                max="1000000"
                                                step="1"
                                                value="{{ $oldItem['quantity_ordered'] ?? '' }}"
                                                required
                                            >
                                        </td>
                                        <td>
                                            <input
                                                name="items[{{ $index }}][unit_cost_jod]"
                                                type="number"
                                                min="0"
                                                max="999999.999"
                                                step="0.001"
                                                value="{{ $oldItem['unit_cost_jod'] ?? '' }}"
                                                required
                                            >
                                        </td>
                                        <td>
                                            <button class="remove-row" type="button">إزالة</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <button class="button secondary" id="add-item" type="button">إضافة كتاب آخر</button>
                    <p class="muted">تُدخل التكلفة بالدينار وتُحفظ بالفلس.</p>
                    <button class="button" type="submit">{{ $editingOrder ? 'حفظ تعديلات المسودة' : 'حفظ كمسودة' }}</button>
                    @if ($editingOrder)
                        <a class="button secondary" href="{{ route('purchase-orders.index') }}">إلغاء التعديل</a>
                    @endif
                </form>
            @endif
        </section>

        <section class="card">
            <h2>الطلبات المسجلة</h2>

            <form class="toolbar" method="GET" action="{{ route('purchase-orders.index') }}">
                <input
                    class="search-input"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="رقم الطلب أو المورد أو اسم الكتاب أو ISBN"
                    aria-label="البحث في أوامر الشراء"
                >

                <select name="status" aria-label="تصفية حسب حالة الطلب">
                    <option value="">كل الحالات</option>
                    <option value="draft" @selected($status === 'draft')>مسودة</option>
                    <option value="approved" @selected($status === 'approved')>معتمد</option>
                    <option value="received" @selected($status === 'received')>مستلم</option>
                    <option value="closed" @selected($status === 'closed')>مغلق</option>
                    <option value="cancelled" @selected($status === 'cancelled')>ملغى</option>
                </select>

                <button class="button" type="submit">تصفية</button>

                @if ($search !== '' || $status !== '')
                    <a class="button secondary" href="{{ route('purchase-orders.index') }}">مسح الفلاتر</a>
                @endif
            </form>

            @if ($purchaseOrders->isEmpty())
                <p class="empty">لا توجد أوامر شراء حتى الآن.</p>
            @else
                <div class="table-wrap">
                    <table class="orders">
                        <thead>
                            <tr>
                                <th>رقم الطلب</th>
                                <th>المورد</th>
                                <th>الفرع</th>
                                <th>تاريخ الطلب</th>
                                <th>الوصول المتوقع</th>
                                <th>عدد البنود</th>
                                <th>الحالة والإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($purchaseOrders as $purchaseOrder)
                                <tr>
                                    <td><strong>{{ $purchaseOrder->order_number }}</strong></td>
                                    <td>{{ $purchaseOrder->supplier->name }}</td>
                                    <td>{{ $purchaseOrder->branch->name }}</td>
                                    <td>{{ $purchaseOrder->ordered_at->format('Y-m-d') }}</td>
                                    <td>
                                        {{ $purchaseOrder->expected_at?->format('Y-m-d') ?? '—' }}
                                        @if (
                                            $purchaseOrder->status === \App\Models\PurchaseOrder::STATUS_APPROVED
                                            && $purchaseOrder->expected_at?->lt(today())
                                        )
                                            <span class="overdue">متأخر</span>
                                        @endif
                                    </td>
                                    <td>{{ $purchaseOrder->items_count }}</td>
                                    <td class="row-actions">
                                        <span class="status">
                                            {{ $statusLabels[$purchaseOrder->status] ?? $purchaseOrder->status }}
                                        </span>

                                        @if ($purchaseOrder->cancelled_at)
                                            <div class="muted">
                                                تاريخ الإلغاء: {{ $purchaseOrder->cancelled_at->format('Y-m-d H:i') }}
                                            </div>
                                            <div class="muted">
                                                أُلغي بواسطة: {{ $purchaseOrder->cancelledBy?->name ?? 'غير مسجل' }}
                                            </div>
                                            <div class="muted">
                                                السبب: {{ $purchaseOrder->cancellation_reason ?: '—' }}
                                            </div>
                                        @endif

                                        <a
                                            class="button secondary"
                                            href="{{ route('purchase-orders.print', $purchaseOrder) }}"
                                            target="_blank"
                                            rel="noopener"
                                        >طباعة</a>

                                        @if ($purchaseOrder->status === \App\Models\PurchaseOrder::STATUS_APPROVED)
                                            <a
                                                class="button receive"
                                                href="{{ route('purchase-orders.receiving.show', $purchaseOrder) }}"
                                            >استلام</a>
                                        @endif

                                        @if ($purchaseOrder->status === \App\Models\PurchaseOrder::STATUS_DRAFT)
                                            <a class="button secondary" href="{{ route('purchase-orders.edit', $purchaseOrder) }}">تعديل المسودة</a>
                                            <form
                                                method="POST"
                                                action="{{ route('purchase-orders.approve', $purchaseOrder) }}"
                                                onsubmit="return confirm('اعتماد هذا الطلب؟')"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <button class="button approve" type="submit">اعتماد الطلب</button>
                                            </form>
                                            <form
                                                method="POST"
                                                action="{{ route('purchase-orders.cancel', $purchaseOrder) }}"
                                                onsubmit="return confirm('إلغاء هذه المسودة؟ سيبقى سجلها محفوظًا.')"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <label for="cancellation-reason-{{ $purchaseOrder->id }}">سبب الإلغاء</label>
                                                <textarea
                                                    id="cancellation-reason-{{ $purchaseOrder->id }}"
                                                    name="cancellation_reason"
                                                    rows="2"
                                                    maxlength="1000"
                                                    required
                                                >{{ old('cancellation_reason') }}</textarea>
                                                @error('cancellation_reason')
                                                    <p class="error">{{ $message }}</p>
                                                @enderror
                                                <button class="button secondary" type="submit">إلغاء المسودة</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                                <tr class="details-row">
                                    <td colspan="7">
                                        <details class="details">
                                            <summary>عرض بنود الطلب</summary>
                                            <div class="table-wrap">
                                                <table class="details-table">
                                                    <thead>
                                                        <tr>
                                                            <th>الكتاب</th>
                                                            <th>الكمية المطلوبة</th>
                                                            <th>الكمية المستلمة</th>
                                                            <th>الكمية المتبقية</th>
                                                            <th>تكلفة الوحدة</th>
                                                            <th>الإجمالي</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($purchaseOrder->items as $item)
                                                            <tr>
                                                                <td>{{ $item->book->title }}</td>
                                                                <td>{{ $item->quantity_ordered }}</td>
                                                                <td>{{ $item->quantity_received }}</td>
                                                                <td>{{ max(0, (int) $item->quantity_ordered - (int) $item->quantity_received) }}</td>
                                                                <td>{{ number_format($item->unit_cost_fils / 1000, 3) }} د.أ</td>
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

    <template id="item-template">
        <tr class="item-row">
            <td>
                <select name="items[__INDEX__][book_id]" required>
                    <option value="">اختر كتابًا</option>
                    @foreach ($books as $book)
                        <option value="{{ $book->id }}">
                            {{ $book->title }}@if ($book->isbn) - {{ $book->isbn }}@endif
                        </option>
                    @endforeach
                </select>
            </td>
            <td>
                <input
                    name="items[__INDEX__][quantity_ordered]"
                    type="number"
                    min="1"
                    max="1000000"
                    step="1"
                    required
                >
            </td>
            <td>
                <input
                    name="items[__INDEX__][unit_cost_jod]"
                    type="number"
                    min="0"
                    max="999999.999"
                    step="0.001"
                    required
                >
            </td>
            <td><button class="remove-row" type="button">إزالة</button></td>
        </tr>
    </template>

    <script>
        const itemsBody = document.getElementById('items-body');
        const itemTemplate = document.getElementById('item-template');
        let nextItemIndex = {{ count($oldItems) }};

        document.getElementById('add-item')?.addEventListener('click', () => {
            const html = itemTemplate.innerHTML.replaceAll('__INDEX__', nextItemIndex++);
            itemsBody.insertAdjacentHTML('beforeend', html);
        });

        itemsBody?.addEventListener('click', (event) => {
            if (!event.target.classList.contains('remove-row')) {
                return;
            }

            const rows = itemsBody.querySelectorAll('.item-row');

            if (rows.length === 1) {
                rows[0].querySelectorAll('select, input').forEach((field) => {
                    field.value = '';
                });
                return;
            }

            event.target.closest('.item-row').remove();
        });
    </script>
</body>
</html>
