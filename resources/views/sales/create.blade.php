<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل بيع | BookShelf ERP</title>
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
            gap: 16px;
            margin-bottom: 20px;
        }
        h1 { margin: 0 0 7px; font-size: 27px; }
        h2 { margin: 0 0 18px; font-size: 19px; }
        .muted, .hint { color: #718096; }
        .muted { font-size: 14px; }
        .card {
            margin-bottom: 18px;
            padding: 22px;
            background: #fff;
            border: 1px solid #dce3ed;
            border-radius: 14px;
            box-shadow: 0 10px 28px rgba(31, 45, 61, .06);
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }
        label { display: block; margin-bottom: 7px; font-weight: 600; }
        input, select, textarea {
            width: 100%;
            min-height: 42px;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #fff;
            color: #172033;
            font: inherit;
        }
        textarea { min-height: 85px; resize: vertical; }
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
        .button.danger { padding: 8px 11px; background: #fff0f0; color: #a12626; }
        .item-row {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(110px, .7fr) minmax(110px, .8fr) auto;
            gap: 12px;
            align-items: end;
            padding: 14px 0;
            border-bottom: 1px solid #e7ecf2;
        }
        .item-row:first-of-type { padding-top: 0; }
        .book-search { margin-bottom: 8px; }
        .stock-hint { margin-top: 6px; color: #718096; font-size: 13px; }
        .stock-hint.error { color: #b42318; }
        .barcode-feedback { min-height: 18px; margin: -2px 0 8px; font-size: 12px; }
        .barcode-feedback.error { color: #b42318; }
        .item-total { min-height: 42px; display: flex; align-items: center; font-weight: bold; }
        .totals {
            max-width: 360px;
            margin: 18px 0 0 auto;
        }
        .total-line {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            padding: 8px 0;
        }
        .total-line.final {
            margin-top: 5px;
            padding-top: 13px;
            border-top: 1px solid #dce3ed;
            font-size: 19px;
            font-weight: bold;
        }
        .error { margin-top: 6px; color: #b42318; font-size: 13px; }
        .alert {
            margin-bottom: 16px;
            padding: 12px 14px;
            border: 1px solid #f0b7b7;
            border-radius: 8px;
            background: #fff4f4;
            color: #9b1c1c;
        }
        .actions { display: flex; justify-content: flex-start; gap: 10px; margin-top: 20px; }
        @media (max-width: 700px) {
            .header { align-items: flex-start; flex-direction: column; }
            .grid { grid-template-columns: 1fr; }
            .item-row { grid-template-columns: 1fr 1fr; }
            .item-row .book-field { grid-column: 1 / -1; }
            .container { width: 100%; }
            .card { padding: 16px; }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>تسجيل عملية بيع</h1>
            <div class="muted">اختر الفرع والكتب والكميات، وسيتم خصمها من المخزون عند الحفظ.</div>
        </div>
        <a class="button secondary" href="{{ route('sales.index') }}">العودة إلى المبيعات</a>
    </header>

    @if ($errors->any())
        <div class="alert">
            <strong>تعذّر حفظ عملية البيع:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('sales.store') }}">
        @csrf

        <section class="card">
            <h2>بيانات البيع</h2>

            <div class="grid">
                <div>
                    <label for="branch_id">الفرع *</label>
                    <select id="branch_id" name="branch_id" required>
                        <option value="">اختر الفرع</option>
                        @foreach ($branches as $branch)
                           <option value="{{ $branch->id }}"
        @selected(old('branch_id', auth()->user()->role === 'staff' ? auth()->user()->branch_id : '') == $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('branch_id') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label for="payment_method">طريقة الدفع *</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>نقدًا</option>
                        <option value="card" @selected(old('payment_method') === 'card')>بطاقة</option>
                        <option value="transfer" @selected(old('payment_method') === 'transfer')>تحويل</option>
                    </select>
                </div>

                <div>
                    <label for="discount">الخصم بالدينار</label>
                    <input id="discount" name="discount" type="number" min="0" step="0.001"
                           value="{{ old('discount', '0.000') }}">
                    <div class="hint">اتركه صفرًا إن لم يوجد خصم.</div>
                    @error('discount') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label for="notes">ملاحظات</label>
                    <textarea id="notes" name="notes">{{ old('notes') }}</textarea>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>كتب البيع</h2>

            <div id="items">
                @php
                    $oldItems = old('items', [['book_id' => '', 'quantity' => 1]]);
                @endphp

                @foreach ($oldItems as $index => $oldItem)
                    <div class="item-row">
                        <div class="book-field">
                            <label>الكتاب *</label>
                            <input type="search" class="book-search" placeholder="ابحث باسم الكتاب أو ISBN" autocomplete="off" aria-label="ابحث باسم الكتاب أو ISBN">
                            <div class="hint barcode-feedback" aria-live="polite">امسح ISBN ثم اضغط Enter لاختياره تلقائيًا.</div>
                            <select name="items[{{ $index }}][book_id]" class="book-select" required>
                                <option value="" data-price="0">اختر كتابًا</option>
                                @foreach ($books as $book)
                                    <option value="{{ $book->id }}"
                                            data-price="{{ $book->selling_price_fils }}"
                                            data-search="{{ $book->title }} {{ $book->isbn }}"
                                            data-isbn="{{ $book->isbn }}"
                                            @selected(($oldItem['book_id'] ?? '') == $book->id)>
                                        {{ $book->title }} — {{ number_format($book->selling_price_fils / 1000, 3) }} د.أ
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label>الكمية *</label>
                            <input name="items[{{ $index }}][quantity]" class="quantity-input"
                                   type="number" min="1" step="1"
                                   value="{{ $oldItem['quantity'] ?? 1 }}" required>
                            <div class="stock-hint" aria-live="polite">اختر الفرع والكتاب لعرض الرصيد.</div>
                        </div>

                        <div>
                            <label>إجمالي السطر</label>
                            <div class="item-total">0.000 د.أ</div>
                        </div>

                        <button class="button danger remove-item" type="button">حذف</button>
                    </div>
                @endforeach
            </div>

            <button class="button secondary" id="add-item" type="button">إضافة كتاب آخر</button>

            <div class="totals">
                <div class="total-line">
                    <span>المجموع قبل الخصم</span>
                    <strong id="subtotal">0.000 د.أ</strong>
                </div>
                <div class="total-line">
                    <span>الخصم</span>
                    <strong id="discount-display">0.000 د.أ</strong>
                </div>
                <div class="total-line final">
                    <span>الإجمالي</span>
                    <strong id="grand-total">0.000 د.أ</strong>
                </div>
            </div>

            <div class="actions">
                <button class="button" type="submit">حفظ البيع وخصم المخزون</button>
                <a class="button secondary" href="{{ route('sales.index') }}">إلغاء</a>
            </div>
        </section>
    </form>
</main>

<template id="item-template">
    <div class="item-row">
        <div class="book-field">
            <label>الكتاب *</label>
            <input type="search" class="book-search" placeholder="ابحث باسم الكتاب أو ISBN" autocomplete="off" aria-label="ابحث باسم الكتاب أو ISBN">
            <div class="hint barcode-feedback" aria-live="polite">امسح ISBN ثم اضغط Enter لاختياره تلقائيًا.</div>
            <select class="book-select" required>
                <option value="" data-price="0">اختر كتابًا</option>
                @foreach ($books as $book)
                    <option value="{{ $book->id }}" data-price="{{ $book->selling_price_fils }}"
                            data-search="{{ $book->title }} {{ $book->isbn }}" data-isbn="{{ $book->isbn }}">
                        {{ $book->title }} — {{ number_format($book->selling_price_fils / 1000, 3) }} د.أ
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label>الكمية *</label>
            <input class="quantity-input" type="number" min="1" step="1" value="1" required>
            <div class="stock-hint" aria-live="polite">اختر الفرع والكتاب لعرض الرصيد.</div>
        </div>

        <div>
            <label>إجمالي السطر</label>
            <div class="item-total">0.000 د.أ</div>
        </div>

        <button class="button danger remove-item" type="button">حذف</button>
    </div>
</template>

<script>
    const itemsContainer = document.getElementById('items');
    const itemTemplate = document.getElementById('item-template');
    const branchSelect = document.getElementById('branch_id');
    const stockByBranch = @js($stockByBranch);
    let nextIndex = {{ count($oldItems) }};

    function formatDinars(fils) {
        return (fils / 1000).toFixed(3) + ' د.أ';
    }

    function filterBooks(searchInput) {
        const row = searchInput.closest('.item-row');
        const bookSelect = row.querySelector('.book-select');
        const searchTerm = searchInput.value.trim().toLocaleLowerCase();

        Array.from(bookSelect.options).forEach((option) => {
            const matchesSearch = (option.dataset.search || '').toLocaleLowerCase().includes(searchTerm);
            option.hidden = option.value !== '' && option.value !== bookSelect.value && !matchesSearch;
        });
    }

    function normalizeIsbn(value) {
        return (value || '').replace(/[\s-]/g, '').toLocaleLowerCase();
    }

    function updateStockAvailability() {
        const branchId = branchSelect.value;
        const rows = Array.from(itemsContainer.querySelectorAll('.item-row'));

        rows.forEach((row) => {
            const bookSelect = row.querySelector('.book-select');
            const quantityInput = row.querySelector('.quantity-input');
            const stockHint = row.querySelector('.stock-hint');
            const bookId = bookSelect.value;

            quantityInput.setCustomValidity('');
            quantityInput.removeAttribute('max');
            stockHint.classList.remove('error');

            if (!branchId || !bookId) {
                stockHint.textContent = 'اختر الفرع والكتاب لعرض الرصيد.';
                return;
            }

            const available = Number(stockByBranch[branchId]?.[bookId] || 0);
            const requestedByOtherRows = rows.reduce((total, otherRow) => {
                if (otherRow === row || otherRow.querySelector('.book-select').value !== bookId) {
                    return total;
                }

                return total + Number(otherRow.querySelector('.quantity-input').value || 0);
            }, 0);
            const allowedForRow = Math.max(0, available - requestedByOtherRows);
            const requested = Number(quantityInput.value || 0);

            quantityInput.max = String(allowedForRow);
            stockHint.textContent = `المتوفر في الفرع: ${available} نسخة.`;

            if (requested > allowedForRow) {
                quantityInput.setCustomValidity(`المتوفر لهذا الكتاب ${available} نسخة فقط في هذا الفرع.`);
                stockHint.textContent += ` الكمية المطلوبة تتجاوز المتاح؛ المتبقي لهذا البند ${allowedForRow}.`;
                stockHint.classList.add('error');
            }
        });
    }

    function updateTotals() {
        let subtotalFils = 0;

        document.querySelectorAll('#items .item-row').forEach((row) => {
            const bookSelect = row.querySelector('.book-select');
            const quantityInput = row.querySelector('.quantity-input');
            const selectedOption = bookSelect.options[bookSelect.selectedIndex];
            const unitPriceFils = Number(selectedOption?.dataset.price || 0);
            const quantity = Math.max(0, Number(quantityInput.value || 0));
            const lineTotalFils = unitPriceFils * quantity;

            subtotalFils += lineTotalFils;
            row.querySelector('.item-total').textContent = formatDinars(lineTotalFils);
        });

        const discountDinars = Number(document.getElementById('discount').value || 0);
        const discountFils = Math.max(0, Math.round(discountDinars * 1000));
        const totalFils = Math.max(0, subtotalFils - discountFils);

        document.getElementById('subtotal').textContent = formatDinars(subtotalFils);
        document.getElementById('discount-display').textContent = formatDinars(discountFils);
        document.getElementById('grand-total').textContent = formatDinars(totalFils);
    }

    document.getElementById('add-item').addEventListener('click', () => {
        const fragment = itemTemplate.content.cloneNode(true);
        const row = fragment.querySelector('.item-row');
        row.querySelector('.book-select').name = `items[${nextIndex}][book_id]`;
        row.querySelector('.quantity-input').name = `items[${nextIndex}][quantity]`;
        nextIndex++;
        itemsContainer.appendChild(fragment);
        updateStockAvailability();
        updateTotals();
    });

    itemsContainer.addEventListener('input', (event) => {
        updateTotals();

        if (event.target.classList.contains('quantity-input')) {
            updateStockAvailability();
        }
    });

    itemsContainer.addEventListener('change', (event) => {
        updateTotals();

        if (event.target.classList.contains('book-select')) {
            updateStockAvailability();
        }
    });

    itemsContainer.addEventListener('input', (event) => {
        if (event.target.classList.contains('book-search')) {
            const feedback = event.target.closest('.book-field').querySelector('.barcode-feedback');
            feedback.textContent = 'امسح ISBN ثم اضغط Enter لاختياره تلقائيًا.';
            feedback.classList.remove('error');
            filterBooks(event.target);
        }
    });

    itemsContainer.addEventListener('keydown', (event) => {
        if (!event.target.classList.contains('book-search') || event.key !== 'Enter') {
            return;
        }

        event.preventDefault();

        const searchInput = event.target;
        const row = searchInput.closest('.item-row');
        const bookSelect = row.querySelector('.book-select');
        const isbn = normalizeIsbn(searchInput.value);
        const feedback = row.querySelector('.barcode-feedback');

        if (!isbn) {
            feedback.textContent = 'أدخل ISBN أو امسحه أولًا.';
            feedback.classList.add('error');
            return;
        }

        const match = Array.from(bookSelect.options).find((option) =>
            option.value !== '' && option.dataset.isbn && normalizeIsbn(option.dataset.isbn) === isbn
        );

        if (!match) {
            feedback.textContent = 'لم يتم العثور على كتاب بهذا الرقم.';
            feedback.classList.add('error');
            return;
        }

        bookSelect.value = match.value;
        bookSelect.dispatchEvent(new Event('change', { bubbles: true }));
        feedback.textContent = `تم اختيار: ${match.textContent.trim()}`;
        feedback.classList.remove('error');
        row.querySelector('.quantity-input').focus();
    });

    itemsContainer.addEventListener('change', (event) => {
        if (event.target.classList.contains('book-select')) {
            const searchInput = event.target.closest('.item-row').querySelector('.book-search');
            const feedback = event.target.closest('.item-row').querySelector('.barcode-feedback');
            searchInput.value = '';
            feedback.textContent = 'امسح ISBN ثم اضغط Enter لاختياره تلقائيًا.';
            feedback.classList.remove('error');
            filterBooks(searchInput);
        }
    });

    branchSelect.addEventListener('change', updateStockAvailability);

    itemsContainer.addEventListener('click', (event) => {
        if (event.target.classList.contains('remove-item')) {
            const rows = itemsContainer.querySelectorAll('.item-row');

            if (rows.length > 1) {
                event.target.closest('.item-row').remove();
                updateStockAvailability();
                updateTotals();
            }
        }
    });

    document.getElementById('discount').addEventListener('input', updateTotals);
    updateStockAvailability();
    updateTotals();
</script>
</body>
</html>
