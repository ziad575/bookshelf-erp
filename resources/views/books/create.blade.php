@php
    $editing = isset($book);
    $selectedAuthors = old(
        'author_ids',
        $editing ? $book->authors->pluck('id')->all() : []
    );
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $editing ? 'تعديل كتاب' : 'إضافة كتاب' }} | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #f3f5f8;
            color: #172033;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }
        .container { width: min(820px, calc(100% - 32px)); margin: 36px auto; }
        .header { margin-bottom: 22px; }
        h1 { margin: 0 0 8px; font-size: 28px; }
        .subtitle { margin: 0; color: #657089; }
        .card {
            padding: 24px;
            background: #fff;
            border: 1px solid #e1e6ee;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgb(23 32 51 / 5%);
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }
        .field { margin-bottom: 18px; }
        .field.full { grid-column: 1 / -1; }
        label { display: block; margin-bottom: 7px; font-weight: 600; }
        input, select {
            width: 100%;
            min-height: 43px;
            padding: 9px 11px;
            border: 1px solid #ccd4e0;
            border-radius: 8px;
            background: #fff;
            color: #172033;
            font: inherit;
        }
        input[type="file"] { padding: 8px; }
        .cover-preview { display: block; width: 110px; max-height: 150px; margin-top: 10px; object-fit: cover; border: 1px solid #e1e6ee; border-radius: 8px; }
        select[multiple] { min-height: 120px; }
        .hint { margin: 6px 0 0; color: #778197; font-size: 12px; }
        .error { margin: 6px 0 0; color: #b42318; font-size: 13px; }
        .error-box {
            margin-bottom: 18px;
            padding: 12px 16px;
            border: 1px solid #f3b8b2;
            border-radius: 8px;
            background: #fff2f0;
            color: #8f1d14;
        }
        .actions { display: flex; gap: 10px; margin-top: 6px; }
        .button {
            display: inline-block;
            padding: 11px 17px;
            border: 0;
            border-radius: 8px;
            background: #2449a3;
            color: #fff;
            font: inherit;
            text-decoration: none;
            cursor: pointer;
        }
        .button.secondary { background: #edf1f7; color: #26344d; }
        @media (max-width: 620px) {
            .grid { grid-template-columns: 1fr; }
            .field.full { grid-column: auto; }
            .card { padding: 18px; }
        }
    </style>
</head>
<body>
    <main class="container">
        <header class="header">
            <h1>{{ $editing ? 'تعديل بيانات الكتاب' : 'إضافة كتاب' }}</h1>
            <p class="subtitle">أدخل البيانات ثم احفظ التغييرات.</p>
        </header>

        <section class="card">
            @if ($errors->any())
                <div class="error-box">يرجى مراجعة الحقول التي تحتوي على أخطاء.</div>
            @endif

            <form
                method="POST"
                action="{{ $editing ? route('books.update', $book) : route('books.store') }}"
                enctype="multipart/form-data"
            >
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif

                <div class="grid">
                    <div class="field full">
                        <label for="title">عنوان الكتاب *</label>
                        <input
                            id="title"
                            name="title"
                            type="text"
                            value="{{ old('title', $book->title ?? '') }}"
                            required
                            maxlength="255"
                        >
                        @error('title') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="isbn">رقم ISBN</label>
                        <input
                            id="isbn"
                            name="isbn"
                            type="text"
                            value="{{ old('isbn', $book->isbn ?? '') }}"
                            maxlength="20"
                        >
                        @error('isbn') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="language">لغة الكتاب</label>
                        <input
                            id="language"
                            name="language"
                            type="text"
                            value="{{ old('language', $book->language ?? 'ar') }}"
                            maxlength="10"
                            placeholder="ar أو en"
                        >
                        @error('language') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field full">
                        <label for="cover">غلاف الكتاب</label>
                        <input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp">
                        <p class="hint">الصيغ المسموحة JPG أو PNG أو WEBP، حتى 2 ميغابايت.</p>
                        @if ($editing && $book->cover_path)
                            <img class="cover-preview" src="{{ route('books.cover', $book) }}" alt="غلاف {{ $book->title }} الحالي">
                        @endif
                        @error('cover') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="genre_id">النوع</label>
                        <select id="genre_id" name="genre_id">
                            <option value="">اختر النوع</option>
                            @foreach ($genres as $genre)
                                <option
                                    value="{{ $genre->id }}"
                                    @selected((string) old('genre_id', $book->genre_id ?? '') === (string) $genre->id)
                                >
                                    {{ $genre->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('genre_id') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="publisher_id">الناشر</label>
                        <select id="publisher_id" name="publisher_id">
                            <option value="">اختر الناشر</option>
                            @foreach ($publishers as $publisher)
                                <option
                                    value="{{ $publisher->id }}"
                                    @selected((string) old('publisher_id', $book->publisher_id ?? '') === (string) $publisher->id)
                                >
                                    {{ $publisher->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('publisher_id') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field full">
                        <label for="author_ids">الكتّاب</label>
                        <select id="author_ids" name="author_ids[]" multiple size="4">
                            @foreach ($authors as $author)
                                <option
                                    value="{{ $author->id }}"
                                    @selected(in_array($author->id, $selectedAuthors))
                                >
                                    {{ $author->name }}
                                </option>
                            @endforeach
                        </select>
                        <p class="hint">يمكن اختيار أكثر من كاتب باستخدام Ctrl أثناء الاختيار.</p>
                        @error('author_ids') <p class="error">{{ $message }}</p> @enderror
                        @error('author_ids.*') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="cost_price_jod">سعر التكلفة بالدينار *</label>
                        <input
                            id="cost_price_jod"
                            name="cost_price_jod"
                            type="number"
                            min="0"
                            max="999999.999"
                            step="0.001"
                            value="{{ old('cost_price_jod', $editing ? number_format($book->cost_price_fils / 1000, 3, '.', '') : '') }}"
                            required
                        >
                        <p class="hint">مثال: 4.000 دينار تُحفظ 4000 فلس.</p>
                        @error('cost_price_jod') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="selling_price_jod">سعر البيع بالدينار *</label>
                        <input
                            id="selling_price_jod"
                            name="selling_price_jod"
                            type="number"
                            min="0"
                            max="999999.999"
                            step="0.001"
                            value="{{ old('selling_price_jod', $editing ? number_format($book->selling_price_fils / 1000, 3, '.', '') : '') }}"
                            required
                        >
                        <p class="hint">مثال: 6.000 دينار تُحفظ 6000 فلس.</p>
                        @error('selling_price_jod') <p class="error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="actions">
                    <button class="button" type="submit">
                        {{ $editing ? 'حفظ التعديلات' : 'حفظ الكتاب' }}
                    </button>
                    <a class="button secondary" href="{{ route('books.index') }}">رجوع للفهرس</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
