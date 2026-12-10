<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بيانات فهرس الكتب | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 30px 16px; background: #f1f4f8; color: #172033; font-family: Arial, Tahoma, sans-serif; }
        .container { width: min(1120px, 100%); margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 15px; margin-bottom: 20px; }
        h1 { margin: 0 0 7px; font-size: 27px; }
        h2 { margin: 0 0 15px; font-size: 19px; }
        .muted { color: #718096; }
        .card { margin-bottom: 16px; padding: 20px; background: #fff; border: 1px solid #dce3ed; border-radius: 14px; box-shadow: 0 10px 28px rgba(31, 45, 61, .06); }
        .button { display: inline-block; padding: 9px 13px; border: 0; border-radius: 8px; background: #294eaa; color: #fff; text-decoration: none; cursor: pointer; font: inherit; white-space: nowrap; }
        .button.secondary { background: #edf1f7; color: #24324a; }
        .alert { margin-bottom: 16px; padding: 12px 14px; border: 1px solid #8fd5a7; border-radius: 8px; background: #effaf2; color: #176b36; }
        .alert.error { border-color: #f0b7b7; background: #fff4f4; color: #9b1c1c; }
        .create-form { display: grid; grid-template-columns: 1fr 2fr auto; align-items: end; gap: 10px; margin-bottom: 18px; padding-bottom: 18px; border-bottom: 1px solid #e7ecf2; }
        .create-form.description { grid-template-columns: 1fr 1.5fr 2fr auto; }
        .span-two { grid-column: span 2; }
        label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; }
        input, textarea { width: 100%; min-height: 40px; padding: 8px 10px; border: 1px solid #ccd4e0; border-radius: 8px; color: #172033; font: inherit; }
        textarea { min-height: 40px; max-height: 90px; resize: vertical; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 680px; }
        th, td { padding: 10px 8px; border-bottom: 1px solid #e7ecf2; text-align: right; vertical-align: middle; }
        th { background: #f7f9fc; color: #53627a; font-size: 13px; }
        td input, td textarea { min-width: 130px; }
        .actions { display: flex; gap: 7px; }
        .empty { padding: 20px; text-align: center; color: #718096; }
        @media (max-width: 760px) {
            .header { align-items: flex-start; flex-direction: column; }
            .create-form, .create-form.description { grid-template-columns: 1fr; }
            .span-two { grid-column: auto; }
            .card { padding: 15px; }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>بيانات فهرس الكتب</h1>
            <div class="muted">إدارة الأنواع والكتّاب والناشرين المستخدمين في بيانات الكتب</div>
        </div>
        <a class="button secondary" href="{{ route('books.index') }}">العودة إلى فهرس الكتب</a>
    </header>

    @if (session('success'))
        <div class="alert">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <section class="card">
        <h2>الأنواع</h2>
        <form class="create-form" method="POST" action="{{ route('books.metadata.genres.store') }}">
            @csrf
            <div><label for="genre-name">اسم النوع *</label><input id="genre-name" name="genre_name" value="{{ old('genre_name') }}" maxlength="255" required></div>
            <div><label for="genre-description">الوصف</label><input id="genre-description" name="genre_description" value="{{ old('genre_description') }}" maxlength="2000"></div>
            <button class="button" type="submit">إضافة نوع</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>النوع</th><th>الوصف</th><th>عدد الكتب</th><th>إجراء</th></tr></thead>
                <tbody>
                @forelse ($genres as $genre)
                    <tr>
                        <td>
                            <form id="genre-{{ $genre->id }}" method="POST" action="{{ route('books.metadata.genres.update', $genre) }}">
                                @csrf
                                @method('PUT')
                            </form>
                            <input form="genre-{{ $genre->id }}" name="genre_name" value="{{ $genre->name }}" maxlength="255" required aria-label="اسم النوع">
                        </td>
                        <td><input form="genre-{{ $genre->id }}" name="genre_description" value="{{ $genre->description }}" maxlength="2000" aria-label="وصف النوع"></td>
                        <td>{{ $genre->books_count }}</td>
                        <td>
                            <form id="genre-delete-{{ $genre->id }}" method="POST" action="{{ route('books.metadata.genres.destroy', $genre) }}" onsubmit="return confirm('هل أنت متأكد من حذف هذا النوع؟')">
                                @csrf
                                @method('DELETE')
                            </form>
                            <div class="actions">
                                <button class="button secondary" type="submit" form="genre-{{ $genre->id }}">حفظ</button>
                                <button class="button secondary" type="submit" form="genre-delete-{{ $genre->id }}">حذف</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">لا توجد أنواع مسجلة.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2>الكتّاب</h2>
        <form class="create-form description" method="POST" action="{{ route('books.metadata.authors.store') }}">
            @csrf
            <div><label for="author-name">اسم الكاتب *</label><input id="author-name" name="author_name" value="{{ old('author_name') }}" maxlength="255" required></div>
            <div class="span-two"><label for="author-bio">نبذة</label><input id="author-bio" name="author_bio" value="{{ old('author_bio') }}" maxlength="5000"></div>
            <button class="button" type="submit">إضافة كاتب</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>الكاتب</th><th>نبذة</th><th>عدد الكتب</th><th>إجراء</th></tr></thead>
                <tbody>
                @forelse ($authors as $author)
                    <tr>
                        <td>
                            <form id="author-{{ $author->id }}" method="POST" action="{{ route('books.metadata.authors.update', $author) }}">
                                @csrf
                                @method('PUT')
                            </form>
                            <input form="author-{{ $author->id }}" name="author_name" value="{{ $author->name }}" maxlength="255" required aria-label="اسم الكاتب">
                        </td>
                        <td><input form="author-{{ $author->id }}" name="author_bio" value="{{ $author->bio }}" maxlength="5000" aria-label="نبذة الكاتب"></td>
                        <td>{{ $author->books_count }}</td>
                        <td><button class="button secondary" type="submit" form="author-{{ $author->id }}">حفظ</button></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">لا يوجد كتّاب مسجلون.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <h2>الناشرون</h2>
        <form class="create-form" method="POST" action="{{ route('books.metadata.publishers.store') }}">
            @csrf
            <div><label for="publisher-name">اسم الناشر *</label><input id="publisher-name" name="publisher_name" value="{{ old('publisher_name') }}" maxlength="255" required></div>
            <div><label for="publisher-country">الدولة</label><input id="publisher-country" name="publisher_country" value="{{ old('publisher_country') }}" maxlength="255"></div>
            <button class="button" type="submit">إضافة ناشر</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>الناشر</th><th>الدولة</th><th>عدد الكتب</th><th>إجراء</th></tr></thead>
                <tbody>
                @forelse ($publishers as $publisher)
                    <tr>
                        <td>
                            <form id="publisher-{{ $publisher->id }}" method="POST" action="{{ route('books.metadata.publishers.update', $publisher) }}">
                                @csrf
                                @method('PUT')
                            </form>
                            <input form="publisher-{{ $publisher->id }}" name="publisher_name" value="{{ $publisher->name }}" maxlength="255" required aria-label="اسم الناشر">
                        </td>
                        <td><input form="publisher-{{ $publisher->id }}" name="publisher_country" value="{{ $publisher->country }}" maxlength="255" aria-label="الدولة"></td>
                        <td>{{ $publisher->books_count }}</td>
                        <td><button class="button secondary" type="submit" form="publisher-{{ $publisher->id }}">حفظ</button></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">لا يوجد ناشرون مسجلون.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
