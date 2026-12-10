<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>فهرس الكتب | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #f3f5f8;
            color: #172033;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }
        .container { width: min(1180px, calc(100% - 32px)); margin: 40px auto; }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 20px;
            margin-bottom: 24px;
        }
        h1 { margin: 0 0 8px; font-size: 30px; }
        .subtitle { margin: 0; color: #657089; }
        .header-actions { display: flex; align-items: center; gap: 14px; }
        .count { color: #657089; white-space: nowrap; }
        .card {
            overflow: hidden;
            background: #fff;
            border: 1px solid #e1e6ee;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgb(23 32 51 / 5%);
        }
        .notice {
            margin: 16px 18px 0;
            padding: 12px 16px;
            border: 1px solid #9bd4ad;
            border-radius: 8px;
            background: #effaf2;
            color: #176b32;
        }
        .toolbar {
            display: grid;
            grid-template-columns: minmax(190px, 2fr) repeat(3, minmax(130px, 1fr)) auto auto auto;
            gap: 10px;
            padding: 18px;
            border-bottom: 1px solid #e8ecf2;
        }
        .search-input {
            min-width: 0;
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #ccd4e0;
            border-radius: 8px;
            font: inherit;
        }
        .toolbar select {
            min-width: 0;
            padding: 10px;
            border: 1px solid #ccd4e0;
            border-radius: 8px;
            background: #fff;
            color: #172033;
            font: inherit;
        }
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
        .button.warning { background: #fff3d6; color: #795200; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: right; }
        th, td {
            padding: 14px 16px;
            border-bottom: 1px solid #edf0f4;
            vertical-align: middle;
        }
        th {
            background: #f8f9fb;
            color: #566177;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }
        td { font-size: 14px; }
        .book-title { font-weight: 700; }
        .book-cell { display: flex; align-items: center; gap: 10px; }
        .cover-thumb { width: 42px; height: 58px; flex: 0 0 auto; object-fit: cover; border: 1px solid #e1e6ee; border-radius: 5px; }
        .muted { margin-top: 4px; color: #778197; font-size: 12px; }
        .price { font-weight: 700; white-space: nowrap; }
        .actions { display: flex; align-items: center; gap: 7px; }
        .actions form { margin: 0; }
        .empty { padding: 42px 18px; color: #657089; text-align: center; }
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 16px 18px;
        }
        .pagination a, .pagination span { color: #2449a3; text-decoration: none; }
        .pagination .disabled { color: #a0a8b7; }
        @media (max-width: 800px) {
            .container { margin: 24px auto; }
            .header { display: block; }
            .header-actions { justify-content: space-between; margin-top: 14px; }
            .toolbar { grid-template-columns: 1fr 1fr; }
            .search-input { grid-column: 1 / -1; }
        }
    </style>
</head>
<body>
    <main class="container">
        <header class="header">
            <div>
                <h1>فهرس الكتب</h1>
                <p class="subtitle">إدارة الكتب والكتّاب والناشرين والأنواع</p>
            </div>

            <div class="header-actions">
                <span class="count">عدد النتائج: {{ $books->total() }}</span>
                @if (auth()->user()->role === 'admin')
                    <a class="button secondary" href="{{ route('books.metadata') }}">إدارة بيانات الفهرس</a>
                    <a class="button" href="{{ route('books.create') }}">إضافة كتاب</a>
                @endif
            </div>
        </header>

        <section class="card">
            @if (session('success'))
                <div class="notice">{{ session('success') }}</div>
            @endif

            <form class="toolbar" method="GET" action="{{ route('books.index') }}">
                <input
                    class="search-input"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="عنوان الكتاب أو ISBN أو المؤلف أو الناشر أو التصنيف"
                    aria-label="ابحث في الكتب"
                >
                <select name="genre_id" aria-label="تصفية حسب النوع">
                    <option value="">كل الأنواع</option>
                    @foreach ($genres as $genre)
                        <option value="{{ $genre->id }}" @selected((string) ($filters['genre_id'] ?? '') === (string) $genre->id)>
                            {{ $genre->name }}
                        </option>
                    @endforeach
                </select>
                <select name="publisher_id" aria-label="تصفية حسب الناشر">
                    <option value="">كل الناشرين</option>
                    @foreach ($publishers as $publisher)
                        <option value="{{ $publisher->id }}" @selected((string) ($filters['publisher_id'] ?? '') === (string) $publisher->id)>
                            {{ $publisher->name }}
                        </option>
                    @endforeach
                </select>
                <select name="status" aria-label="تصفية حسب الحالة">
                    <option value="">كل الحالات</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>نشط</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>متوقف</option>
                </select>
                <button class="button" type="submit">بحث</button>
                <a class="button secondary" href="{{ route('books.export', request()->only(['search', 'genre_id', 'publisher_id', 'status'])) }}">تنزيل CSV</a>

                @if ($search !== '' || !empty($filters['genre_id']) || !empty($filters['publisher_id']) || !empty($filters['status']))
                        <a class="button secondary" href="{{ route('books.index') }}">مسح الفلاتر</a>
                @endif
            </form>

            @if ($books->isEmpty())
                <div class="empty">
                    @if ($search !== '' || !empty($filters['genre_id']) || !empty($filters['publisher_id']) || !empty($filters['status']))
                        لا توجد كتب تطابق الفلاتر المحددة.
                    @else
                        لا توجد كتب في الفهرس حتى الآن.
                    @endif
                </div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>الكتاب</th>
                                <th>الكاتب</th>
                                <th>النوع</th>
                                <th>الناشر</th>
                                <th>سعر البيع</th>
                                <th>الحالة</th>
                                @if (auth()->user()->role === 'admin')
                                    <th>الإجراءات</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($books as $book)
                                <tr>
                                    <td>
                                        <div class="book-cell">
                                            @if ($book->cover_path)
                                                <img class="cover-thumb" src="{{ route('books.cover', $book) }}" alt="غلاف {{ $book->title }}" loading="lazy">
                                            @endif
                                            <div>
                                                <div class="book-title">{{ $book->title }}</div>
                                                <div class="muted">ISBN: {{ $book->isbn ?: 'غير مسجل' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $book->authors->pluck('name')->implode('، ') ?: 'غير محدد' }}</td>
                                    <td>{{ $book->genre?->name ?? 'غير محدد' }}</td>
                                    <td>{{ $book->publisher?->name ?? 'غير محدد' }}</td>
                                    <td class="price">
                                        {{ number_format($book->selling_price_fils / 1000, 3) }} د.أ
                                    </td>
                                    <td>{{ $book->is_active ? 'نشط' : 'متوقف' }}</td>
                                    @if (auth()->user()->role === 'admin')
                                        <td>
                                            <div class="actions">
                                                <a class="button secondary" href="{{ route('books.edit', $book) }}">
                                                    تعديل
                                                </a>

                                                <form
                                                    method="POST"
                                                    action="{{ route('books.status', $book) }}"
                                                    onsubmit="return confirm('هل تريد تغيير حالة هذا الكتاب؟')"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="button warning" type="submit">
                                                        {{ $book->is_active ? 'إيقاف' : 'تفعيل' }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($books->hasPages())
                    <nav class="pagination" aria-label="التنقل بين صفحات الكتب">
                        @if ($books->onFirstPage())
                            <span class="disabled">السابق</span>
                        @else
                            <a href="{{ $books->previousPageUrl() }}">السابق</a>
                        @endif

                        <span>صفحة {{ $books->currentPage() }} من {{ $books->lastPage() }}</span>

                        @if ($books->hasMorePages())
                            <a href="{{ $books->nextPageUrl() }}">التالي</a>
                        @else
                            <span class="disabled">التالي</span>
                        @endif
                    </nav>
                @endif
            @endif
        </section>
    </main>
</body>
</html>
