<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المخزون | BookShelf ERP</title>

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

        .header-actions { display: flex; gap: 8px; flex-wrap: wrap; }

        h1 { margin: 0 0 8px; font-size: 29px; }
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

        .success {
            margin-bottom: 18px;
            padding: 12px 15px;
            border: 1px solid #9bd4ad;
            border-radius: 8px;
            background: #effaf2;
            color: #176b32;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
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

        textarea {
            min-height: 75px;
            resize: vertical;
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

        .toolbar {
            display: flex;
            align-items: end;
            gap: 12px;
        }

        .toolbar .field {
            width: min(360px, 100%);
            margin: 0;
        }

        .movement-filters {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr)) auto;
            align-items: end;
            gap: 12px;
            margin-bottom: 18px;
        }

        .movement-filters .field { margin: 0; }

        .error {
            margin: 6px 0 0;
            color: #b42318;
            font-size: 13px;
        }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: right;
        }

        th, td {
            padding: 13px 15px;
            border-bottom: 1px solid #edf0f4;
            vertical-align: top;
        }

        th {
            background: #f8f9fb;
            color: #566177;
            font-size: 13px;
            white-space: nowrap;
        }

        .muted { color: #778197; font-size: 12px; }
        .balance { font-weight: 700; }
        .increase { color: #176b32; font-weight: 700; }
        .decrease { color: #b42318; font-weight: 700; }
        .low-stock { color: #b42318; font-weight: 700; }
        .normal-stock { color: #176b32; font-weight: 700; }
        .empty { padding: 20px 0; color: #657089; }

        .pagination {
            display: flex;
            justify-content: space-between;
            padding-top: 16px;
        }

        .pagination a {
            color: #2449a3;
            text-decoration: none;
        }

        @media (max-width: 760px) {
            .header { display: block; }
            .grid { grid-template-columns: 1fr; }
            .field.full { grid-column: auto; }
            .toolbar { align-items: stretch; flex-direction: column; }
            .toolbar .field { width: 100%; }
            .movement-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .movement-filter-actions { grid-column: 1 / -1; }
        }
    </style>
</head>
<body>
    @php
        $movementLabels = [
            'opening' => 'رصيد افتتاحي',
            'purchase_receipt' => 'استلام توريد',
            'sale' => 'بيع',
            'return' => 'إرجاع',
            'adjustment' => 'تسوية مخزون',
            'transfer_out' => 'نقل إلى فرع آخر',
            'transfer_in' => 'استلام من فرع آخر',
        ];
    @endphp

    <main class="container">
        <header class="header">
            <div>
                <h1>إدارة المخزون</h1>
                <p class="subtitle">الأرصدة والتنبيهات محسوبة من سجل الحركات وحدود إعادة الطلب.</p>
            </div>

            <div class="header-actions">
                @if ($isAdmin)
                    <a class="button" href="{{ route('inventory.transfers.index') }}">سجل التحويلات بين الفروع</a>
                @endif
                <a class="button secondary" href="{{ route('books.index') }}">العودة إلى فهرس الكتب</a>
            </div>
        </header>

        @if (session('success'))
            <div class="success">{{ session('success') }}</div>
        @endif

        <section class="card">
            <h2>عرض مخزون فرع</h2>

            @if ($branches->isEmpty())
                <p class="empty">لا توجد فروع نشطة. أضف فرعًا أولًا.</p>
            @else
                <form class="toolbar" method="GET" action="{{ route('inventory.index') }}">
                    <div class="field">
                        <label for="branch_filter">الفرع</label>
                        <select id="branch_filter" name="branch_id" required>
                            @foreach ($branches as $branch)
                                <option
                                    value="{{ $branch->id }}"
                                    @selected($selectedBranch && $selectedBranch->id === $branch->id)
                                >
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="movement_search" value="{{ $movementFilters['movement_search'] ?? '' }}">
                        <input type="hidden" name="movement_book_id" value="{{ $movementFilters['movement_book_id'] ?? '' }}">
                        <input type="hidden" name="movement_type" value="{{ $movementFilters['movement_type'] ?? '' }}">
                        <input type="hidden" name="movement_from_date" value="{{ $movementFilters['movement_from_date'] ?? '' }}">
                        <input type="hidden" name="movement_to_date" value="{{ $movementFilters['movement_to_date'] ?? '' }}">
                    </div>

                    <button class="button" type="submit">عرض المخزون</button>
                </form>
            @endif
        </section>

        @if ($selectedBranch)
            <section class="card">
                <h2>تسجيل رصيد أو تسوية - {{ $selectedBranch->name }}</h2>

                <form method="POST" action="{{ route('inventory.movements.store') }}">
                    @csrf
                    <input type="hidden" name="branch_id" value="{{ $selectedBranch->id }}">

                    <div class="grid">
                        <div class="field">
                            <label for="book_id">الكتاب</label>
                            <select id="book_id" name="book_id" required>
                                <option value="">اختر كتابًا</option>
                                @foreach ($availableBooks as $bookOption)
                                    <option
                                        value="{{ $bookOption->id }}"
                                        @selected((string) old('book_id') === (string) $bookOption->id)
                                    >
                                        {{ $bookOption->title }}
                                    </option>
                                @endforeach
                            </select>
                            @error('book_id') <p class="error">{{ $message }}</p> @enderror
                        </div>

                        <div class="field">
                            <label for="movement_type">نوع الحركة</label>
                            <select id="movement_type" name="movement_type" required>
                                <option value="opening" @selected(old('movement_type') === 'opening')>
                                    رصيد افتتاحي
                                </option>
                                <option value="adjustment" @selected(old('movement_type') === 'adjustment')>
                                    تسوية مخزون
                                </option>
                            </select>
                            @error('movement_type') <p class="error">{{ $message }}</p> @enderror
                        </div>

                        <div class="field">
                            <label for="direction">اتجاه الحركة</label>
                            <select id="direction" name="direction" required>
                                <option value="add" @selected(old('direction') === 'add')>
                                    إضافة إلى المخزون
                                </option>
                                <option value="remove" @selected(old('direction') === 'remove')>
                                    سحب من المخزون
                                </option>
                            </select>
                            @error('direction') <p class="error">{{ $message }}</p> @enderror
                        </div>

                        <div class="field">
                            <label for="quantity">الكمية</label>
                            <input
                                id="quantity"
                                name="quantity"
                                type="number"
                                min="1"
                                max="1000000"
                                step="1"
                                value="{{ old('quantity') }}"
                                required
                            >
                            @error('quantity') <p class="error">{{ $message }}</p> @enderror
                        </div>

                        <div class="field full">
                            <label for="note">سبب الحركة</label>
                            <textarea id="note" name="note" maxlength="1000" required>{{ old('note') }}</textarea>
                            @error('note') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <button class="button" type="submit">حفظ الحركة</button>
                </form>
            </section>

            @if ($isAdmin && $branches->count() > 1)
                <section class="card">
                    <h2>نقل كتاب بين الفروع</h2>

                    <p class="muted">
                        سيُخصم العدد من الفرع المصدر ويُضاف إلى الفرع المستقبِل، مع تسجيل الحركتين.
                    </p>

                    <form method="POST" action="{{ route('inventory.transfers.store') }}">
                        @csrf

                        <div class="grid">
                            <div class="field">
                                <label for="from_branch_id">الفرع المصدر</label>
                                <select id="from_branch_id" name="from_branch_id" required>
                                    <option value="">اختر الفرع المصدر</option>
                                    @foreach ($branches as $branch)
                                        <option
                                            value="{{ $branch->id }}"
                                            @selected((string) old('from_branch_id', $selectedBranch->id) === (string) $branch->id)
                                        >
                                            {{ $branch->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('from_branch_id') <p class="error">{{ $message }}</p> @enderror
                            </div>

                            <div class="field">
                                <label for="to_branch_id">الفرع المستقبِل</label>
                                <select id="to_branch_id" name="to_branch_id" required>
                                    <option value="">اختر الفرع المستقبِل</option>
                                    @foreach ($branches as $branch)
                                        <option
                                            value="{{ $branch->id }}"
                                            @selected((string) old('to_branch_id') === (string) $branch->id)
                                        >
                                            {{ $branch->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('to_branch_id') <p class="error">{{ $message }}</p> @enderror
                            </div>

                            <div class="field">
                                <label for="transfer_book_id">الكتاب</label>
                                <select id="transfer_book_id" name="transfer_book_id" required>
                                    <option value="">اختر كتابًا</option>
                                    @foreach ($availableBooks as $bookOption)
                                        <option
                                            value="{{ $bookOption->id }}"
                                            @selected((string) old('transfer_book_id') === (string) $bookOption->id)
                                        >
                                            {{ $bookOption->title }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('transfer_book_id') <p class="error">{{ $message }}</p> @enderror
                            </div>

                            <div class="field">
                                <label for="transfer_quantity">الكمية</label>
                                <input
                                    id="transfer_quantity"
                                    name="transfer_quantity"
                                    type="number"
                                    min="1"
                                    max="1000000"
                                    step="1"
                                    value="{{ old('transfer_quantity') }}"
                                    required
                                >
                                @error('transfer_quantity') <p class="error">{{ $message }}</p> @enderror
                            </div>

                            <div class="field full">
                                <label for="transfer_note">سبب النقل</label>
                                <textarea
                                    id="transfer_note"
                                    name="transfer_note"
                                    maxlength="1000"
                                    required
                                >{{ old('transfer_note') }}</textarea>
                                @error('transfer_note') <p class="error">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <button class="button" type="submit">تنفيذ النقل</button>
                    </form>
                </section>
            @endif

            <section class="card">
                <h2>تحديد حد إعادة الطلب - {{ $selectedBranch->name }}</h2>

                <form method="POST" action="{{ route('inventory.reorder-levels.store') }}">
                    @csrf
                    <input type="hidden" name="branch_id" value="{{ $selectedBranch->id }}">

                    <div class="grid">
                        <div class="field">
                            <label for="reorder_book_id">الكتاب</label>
                            <select id="reorder_book_id" name="book_id" required>
                                <option value="">اختر كتابًا</option>
                                @foreach ($availableBooks as $bookOption)
                                    <option
                                        value="{{ $bookOption->id }}"
                                        @selected((string) old('book_id') === (string) $bookOption->id)
                                    >
                                        {{ $bookOption->title }}
                                    </option>
                                @endforeach
                            </select>
                            @error('book_id') <p class="error">{{ $message }}</p> @enderror
                        </div>

                        <div class="field">
                            <label for="minimum_quantity">نبّهني عند هذا الرصيد أو أقل</label>
                            <input
                                id="minimum_quantity"
                                name="minimum_quantity"
                                type="number"
                                min="1"
                                max="1000000"
                                step="1"
                                value="{{ old('minimum_quantity') }}"
                                required
                            >
                            @error('minimum_quantity') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <button class="button" type="submit">حفظ حد إعادة الطلب</button>
                </form>
            </section>

            <section class="card">
                <h2>الأرصدة الحالية - {{ $selectedBranch->name }}</h2>

                <form class="toolbar" method="GET" action="{{ route('inventory.index') }}">
                    <input type="hidden" name="branch_id" value="{{ $selectedBranch->id }}">
                    <input type="hidden" name="movement_book_id" value="{{ $movementFilters['movement_book_id'] ?? '' }}">
                    <input type="hidden" name="movement_type" value="{{ $movementFilters['movement_type'] ?? '' }}">
                    <input type="hidden" name="movement_from_date" value="{{ $movementFilters['movement_from_date'] ?? '' }}">
                    <input type="hidden" name="movement_to_date" value="{{ $movementFilters['movement_to_date'] ?? '' }}">
                    <input
                        class="search-input"
                        type="search"
                        name="stock_search"
                        value="{{ $stockSearch }}"
                        placeholder="ابحث بعنوان الكتاب أو ISBN"
                        aria-label="البحث في أرصدة الكتب"
                    >
                    <button class="button" type="submit">بحث</button>
                    @if ($stockSearch !== '')
                        <a class="button secondary" href="{{ route('inventory.index', ['branch_id' => $selectedBranch->id]) }}">مسح البحث</a>
                    @endif
                    <a
                        class="button secondary"
                        href="{{ route('reports.inventory.export', ['branch_id' => $selectedBranch->id, 'search' => $stockSearch]) }}"
                    >تنزيل تقرير المخزون Excel</a>
                    <a
                        class="button secondary"
                        href="{{ route('reports.inventory.export.csv', ['branch_id' => $selectedBranch->id, 'search' => $stockSearch]) }}"
                    >تنزيل CSV</a>
                </form>

                @if ($books->isEmpty())
                    <p class="empty">لا توجد كتب أو حركات مخزون لعرضها.</p>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>الكتاب</th>
                                    <th>ISBN</th>
                                    <th>الرصيد</th>
                                    <th>حد إعادة الطلب</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($books as $book)
                                    @php
                                        $stock = (int) ($book->stock_on_hand ?? 0);
                                        $minimum = $book->reorderLevels->first()?->minimum_quantity;
                                        $isLow = $minimum !== null && $stock <= $minimum;
                                    @endphp
                                    <tr>
                                        <td>
                                            {{ $book->title }}
                                            @unless ($book->is_active)
                                                <span class="muted">(موقوف)</span>
                                            @endunless
                                        </td>
                                        <td>{{ $book->isbn ?: 'غير مسجل' }}</td>
                                        <td class="balance">{{ $stock }} نسخة</td>
                                        <td>{{ $minimum ?? 'غير محدد' }}</td>
                                        <td>
                                            @if (! $book->is_active)
                                                <span class="muted">إعادة الطلب متوقفة</span>
                                            @elseif ($minimum === null)
                                                <span class="muted">لم يُحدد الحد</span>
                                            @elseif ($isLow)
                                                <span class="low-stock">مخزون منخفض</span>
                                            @else
                                                <span class="normal-stock">طبيعي</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($books->hasPages())
                        <nav class="pagination" aria-label="صفحات المخزون">
                            @if ($books->onFirstPage())
                                <span class="muted">السابق</span>
                            @else
                                <a href="{{ $books->previousPageUrl() }}">السابق</a>
                            @endif

                            <span>صفحة {{ $books->currentPage() }} من {{ $books->lastPage() }}</span>

                            @if ($books->hasMorePages())
                                <a href="{{ $books->nextPageUrl() }}">التالي</a>
                            @else
                                <span class="muted">التالي</span>
                            @endif
                        </nav>
                    @endif
                @endif
            </section>

            <section class="card">
                <h2>سجل الحركات - {{ $selectedBranch->name }}</h2>

                <form class="movement-filters" method="GET" action="{{ route('inventory.index') }}">
                    <input type="hidden" name="branch_id" value="{{ $selectedBranch->id }}">

                    <div class="field">
                        <label for="movement_search">بحث في الكتاب أو الملاحظة أو رقم المرجع</label>
                        <input
                            id="movement_search"
                            name="movement_search"
                            type="search"
                            value="{{ $movementSearch }}"
                            placeholder="عنوان الكتاب أو ISBN أو رقم البيع أو ملاحظة الحركة"
                        >
                    </div>

                    <div class="field">
                        <label for="movement_book_id">الكتاب</label>
                        <select id="movement_book_id" name="movement_book_id">
                            <option value="">كل الكتب</option>
                            @foreach ($availableBooks as $bookOption)
                                <option value="{{ $bookOption->id }}" @selected(($movementFilters['movement_book_id'] ?? '') == $bookOption->id)>
                                    {{ $bookOption->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="movement_type">نوع الحركة</label>
                        <select id="movement_type" name="movement_type">
                            <option value="">كل الأنواع</option>
                            @foreach ($movementLabels as $type => $label)
                                <option value="{{ $type }}" @selected(($movementFilters['movement_type'] ?? '') === $type)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="movement_from_date">من تاريخ</label>
                        <input id="movement_from_date" name="movement_from_date" type="date"
                               value="{{ $movementFilters['movement_from_date'] ?? '' }}">
                    </div>

                    <div class="field">
                        <label for="movement_to_date">إلى تاريخ</label>
                        <input id="movement_to_date" name="movement_to_date" type="date"
                               value="{{ $movementFilters['movement_to_date'] ?? '' }}">
                    </div>

                    <div class="movement-filter-actions">
                        <button class="button" type="submit">تصفية الحركات</button>
                        <a class="button secondary" href="{{ route('inventory.movements.export', [
                            'branch_id' => $selectedBranch->id,
                            'movement_search' => $movementSearch,
                            'movement_book_id' => $movementFilters['movement_book_id'] ?? '',
                            'movement_type' => $movementFilters['movement_type'] ?? '',
                            'movement_from_date' => $movementFilters['movement_from_date'] ?? '',
                            'movement_to_date' => $movementFilters['movement_to_date'] ?? '',
                        ]) }}">
                            تنزيل CSV
                        </a>
                        @if ($movementSearch !== ''
                            || ! empty($movementFilters['movement_book_id'])
                            || ! empty($movementFilters['movement_type'])
                            || ! empty($movementFilters['movement_from_date'])
                            || ! empty($movementFilters['movement_to_date']))
                            <a class="button secondary" href="{{ route('inventory.index', ['branch_id' => $selectedBranch->id]) }}">
                                مسح الفلاتر
                            </a>
                        @endif
                    </div>
                </form>

                @if ($movements->isEmpty())
                    <p class="empty">لا توجد حركات مسجلة لهذا الفرع حتى الآن.</p>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>التاريخ والوقت</th>
                                    <th>الكتاب</th>
                                    <th>نوع الحركة</th>
                                    <th>التغيير</th>
                                    <th>السبب</th>
                                    <th>المستخدم</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($movements as $movement)
                                    <tr>
                                        <td>{{ $movement->created_at->format('Y-m-d H:i') }}</td>
                                        <td>{{ $movement->book?->title ?? 'كتاب محذوف' }}</td>
                                        <td>{{ $movementLabels[$movement->movement_type] ?? $movement->movement_type }}</td>
                                        <td class="{{ $movement->quantity_change > 0 ? 'increase' : 'decrease' }}">
                                            {{ sprintf('%+d', $movement->quantity_change) }} نسخة
                                        </td>
                                        <td>{{ $movement->note }}</td>
                                        <td>{{ $movement->createdBy?->name ?? 'غير مسجل' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($movements->hasPages())
                        <nav class="pagination" aria-label="صفحات سجل الحركات">
                            @if ($movements->onFirstPage())
                                <span class="muted">السابق</span>
                            @else
                                <a href="{{ $movements->previousPageUrl() }}">السابق</a>
                            @endif

                            <span>صفحة {{ $movements->currentPage() }} من {{ $movements->lastPage() }}</span>

                            @if ($movements->hasMorePages())
                                <a href="{{ $movements->nextPageUrl() }}">التالي</a>
                            @else
                                <span class="muted">التالي</span>
                            @endif
                        </nav>
                    @endif
                @endif
            </section>
        @endif
    </main>
</body>
</html>
