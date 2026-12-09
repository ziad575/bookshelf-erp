<div>
    <!-- Life is available only in the present moment. - Thich Nhat Hanh -->
</div>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل المورد | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 32px 16px;
            background: #f3f5f8;
            color: #172033;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }
        .container { width: min(760px, 100%); margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 14px; margin-bottom: 20px; }
        h1 { margin: 0 0 7px; font-size: 27px; }
        h2 { margin: 0 0 16px; font-size: 19px; }
        .muted { color: #718096; }
        .card { padding: 22px; background: #fff; border: 1px solid #dce3ed; border-radius: 14px; box-shadow: 0 10px 28px rgba(31, 45, 61, .06); }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .field { margin-bottom: 15px; }
        .field.full { grid-column: 1 / -1; }
        label { display: block; margin-bottom: 7px; font-weight: 600; }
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
        textarea { min-height: 90px; resize: vertical; }
        .button { display: inline-block; padding: 10px 15px; border: 0; border-radius: 8px; background: #2449a3; color: #fff; text-decoration: none; cursor: pointer; font: inherit; }
        .button.secondary { background: #edf1f7; color: #26344d; }
        .actions { display: flex; gap: 9px; margin-top: 8px; }
        .error { margin: 6px 0 0; color: #b42318; font-size: 13px; }
        @media (max-width: 620px) {
            body { padding: 20px 10px; }
            .header { align-items: flex-start; flex-direction: column; }
            .grid { grid-template-columns: 1fr; }
            .field.full { grid-column: auto; }
            .card { padding: 16px; }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>تعديل بيانات المورد</h1>
            <div class="muted">{{ $supplier->name }}</div>
        </div>
        <a class="button secondary" href="{{ route('suppliers.index') }}">العودة إلى الموردين</a>
    </header>

    <section class="card">
        <h2>بيانات التواصل</h2>
        <p class="muted">تعديل بيانات التواصل لا يغيّر حالة المورد.</p>

        <form method="POST" action="{{ route('suppliers.update', $supplier) }}">
            @csrf
            @method('PUT')

            <div class="grid">
                <div class="field">
                    <label for="name">اسم المورد *</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $supplier->name) }}"
                           maxlength="255" required>
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="contact_name">اسم الشخص المسؤول</label>
                    <input id="contact_name" name="contact_name" type="text"
                           value="{{ old('contact_name', $supplier->contact_name) }}" maxlength="255">
                    @error('contact_name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="phone">رقم الهاتف</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $supplier->phone) }}"
                           maxlength="30">
                    @error('phone') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="email">البريد الإلكتروني</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $supplier->email) }}"
                           maxlength="255">
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="field full">
                    <label for="address">العنوان</label>
                    <textarea id="address" name="address" maxlength="2000">{{ old('address', $supplier->address) }}</textarea>
                    @error('address') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="actions">
                <button class="button" type="submit">حفظ التعديلات</button>
                <a class="button secondary" href="{{ route('suppliers.index') }}">إلغاء</a>
            </div>
        </form>
    </section>
</main>
</body>
</html>
