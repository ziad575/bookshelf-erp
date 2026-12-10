<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الموردون | BookShelf ERP</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f3f5f8;
            color: #172033;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }

        .container {
            width: min(1120px, calc(100% - 32px));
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

        input, textarea {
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
            padding: 9px 14px;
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
        .button.warning { background: #fff3d6; color: #795200; }

        .toolbar {
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
        }

        .search-input {
            flex: 1;
            min-width: 0;
        }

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
        .active { color: #176b32; font-weight: 600; }
        .inactive { color: #795200; font-weight: 600; }
        .empty { padding: 24px 12px; color: #657089; text-align: center; }
        .actions { display: flex; align-items: center; gap: 6px; }
        .actions form { display: inline; margin: 0; }

        .links {
            display: flex;
            justify-content: space-between;
            padding-top: 16px;
        }

        .links a { color: #2449a3; text-decoration: none; }

        @media (max-width: 680px) {
            .header { display: block; }
            .grid { grid-template-columns: 1fr; }
            .field.full { grid-column: auto; }
            .toolbar { flex-wrap: wrap; }
            .search-input { flex-basis: 100%; }
        }
    </style>
</head>
<body>
    <main class="container">
        <header class="header">
            <div>
                <h1>الموردون</h1>
                <p class="subtitle">إدارة بيانات الموردين وحالة التعامل معهم.</p>
            </div>

            <div>
                <a class="button secondary" href="{{ route('books.index') }}">فهرس الكتب</a>
                <a class="button secondary" href="{{ route('inventory.index') }}">المخزون</a>
            </div>
        </header>

        @if (session('success'))
            <div class="success">{{ session('success') }}</div>
        @endif

        <section class="card">
            <h2>إضافة مورد</h2>

            <form method="POST" action="{{ route('suppliers.store') }}">
                @csrf

                <div class="grid">
                    <div class="field">
                        <label for="name">اسم المورد *</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            maxlength="255"
                            required
                        >
                        @error('name') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="contact_name">اسم الشخص المسؤول</label>
                        <input
                            id="contact_name"
                            name="contact_name"
                            type="text"
                            value="{{ old('contact_name') }}"
                            maxlength="255"
                        >
                        @error('contact_name') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="phone">رقم الهاتف</label>
                        <input
                            id="phone"
                            name="phone"
                            type="tel"
                            value="{{ old('phone') }}"
                            maxlength="30"
                        >
                        @error('phone') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="email">البريد الإلكتروني</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            maxlength="255"
                        >
                        @error('email') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field full">
                        <label for="address">العنوان</label>
                        <textarea
                            id="address"
                            name="address"
                            maxlength="2000"
                        >{{ old('address') }}</textarea>
                        @error('address') <p class="error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <button class="button" type="submit">حفظ المورد</button>
            </form>
        </section>

        <section class="card">
            <h2>قائمة الموردين</h2>

            <form class="toolbar" method="GET" action="{{ route('suppliers.index') }}">
                <input
                    class="search-input"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="ابحث بالاسم أو المسؤول أو الهاتف أو البريد"
                    aria-label="البحث عن مورد"
                >
                <select name="status" aria-label="تصفية حسب حالة المورد">
                    <option value="">كل الحالات</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>نشط</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>متوقف</option>
                </select>
                <button class="button" type="submit">بحث</button>
                <a class="button secondary" href="{{ route('suppliers.export', array_filter($filters, fn ($value) => $value !== '' && $value !== null)) }}">تنزيل CSV</a>

                @if ($search !== '' || ! empty($filters['status']))
                    <a class="button secondary" href="{{ route('suppliers.index') }}">مسح البحث</a>
                @endif
            </form>

            @if ($suppliers->isEmpty())
                <div class="empty">لا يوجد موردون يطابقون الفلاتر المحددة.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>المورد</th>
                                <th>الشخص المسؤول</th>
                                <th>الهاتف</th>
                                <th>البريد الإلكتروني</th>
                                <th>الحالة</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($suppliers as $supplier)
                                <tr>
                                    <td>
                                        <strong>{{ $supplier->name }}</strong>
                                        @if ($supplier->address)
                                            <div class="muted">{{ $supplier->address }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $supplier->contact_name ?: 'غير محدد' }}</td>
                                    <td>{{ $supplier->phone ?: 'غير محدد' }}</td>
                                    <td>{{ $supplier->email ?: 'غير محدد' }}</td>
                                    <td>
                                        @if ($supplier->is_active)
                                            <span class="active">نشط</span>
                                        @else
                                            <span class="inactive">متوقف</span>
                                        @endif
                                    </td>
                                    <td class="actions">
                                        <a class="button secondary" href="{{ route('suppliers.show', $supplier) }}">
                                            عرض
                                        </a>
                                        <a class="button secondary" href="{{ route('suppliers.edit', $supplier) }}">
                                            تعديل
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('suppliers.status', $supplier) }}"
                                            onsubmit="return confirm('هل تريد تغيير حالة هذا المورد؟')"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button class="button warning" type="submit">
                                                {{ $supplier->is_active ? 'إيقاف' : 'تفعيل' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($suppliers->hasPages())
                    <nav class="links" aria-label="صفحات الموردين">
                        @if ($suppliers->onFirstPage())
                            <span class="muted">السابق</span>
                        @else
                            <a href="{{ $suppliers->previousPageUrl() }}">السابق</a>
                        @endif

                        <span>
                            صفحة {{ $suppliers->currentPage() }} من {{ $suppliers->lastPage() }}
                        </span>

                        @if ($suppliers->hasMorePages())
                            <a href="{{ $suppliers->nextPageUrl() }}">التالي</a>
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
