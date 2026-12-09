<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تغيير كلمة المرور | BookShelf ERP</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 24px;
            display: grid;
            place-items: center;
            background: #f1f4f8;
            color: #172033;
            font-family: Arial, Tahoma, sans-serif;
        }

        .card {
            width: min(460px, 100%);
            padding: 28px;
            background: #fff;
            border: 1px solid #dce3ed;
            border-radius: 14px;
            box-shadow: 0 10px 28px rgba(31, 45, 61, .08);
        }

        h1 {
            margin: 0 0 8px;
            font-size: 23px;
        }

        .muted {
            margin: 0 0 22px;
            color: #718096;
            font-size: 14px;
        }

        label {
            display: block;
            margin: 16px 0 7px;
            font-weight: bold;
        }

        input {
            width: 100%;
            min-height: 42px;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font: inherit;
        }

        button, .link {
            display: inline-block;
            padding: 11px 15px;
            border: 0;
            border-radius: 8px;
            background: #294eaa;
            color: #fff;
            text-decoration: none;
            text-align: center;
            font: inherit;
            cursor: pointer;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 22px;
        }

        .link {
            background: #edf1f7;
            color: #24324a;
        }

        .message {
            margin-bottom: 16px;
            padding: 12px;
            border-radius: 7px;
            background: #edf9f0;
            color: #176b35;
        }

        .error {
            margin-top: 6px;
            color: #b42318;
            font-size: 13px;
        }

        .error-list {
            margin-bottom: 16px;
            padding: 12px 28px 12px 12px;
            border-radius: 7px;
            background: #fff0f0;
            color: #b42318;
        }
    </style>
</head>
<body>
<main class="card">
    <h1>تغيير كلمة المرور</h1>
    <p class="muted">أدخل كلمة المرور الحالية، ثم اختر كلمة مرور جديدة.</p>

    @if (session('success'))
        <div class="message">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <ul class="error-list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')

        <label for="current_password">كلمة المرور الحالية</label>
        <input
            id="current_password"
            name="current_password"
            type="password"
            autocomplete="current-password"
            required
        >

        <label for="password">كلمة المرور الجديدة</label>
        <input
            id="password"
            name="password"
            type="password"
            autocomplete="new-password"
            minlength="8"
            required
        >

        <label for="password_confirmation">تأكيد كلمة المرور الجديدة</label>
        <input
            id="password_confirmation"
            name="password_confirmation"
            type="password"
            autocomplete="new-password"
            minlength="8"
            required
        >

        <div class="actions">
            <button type="submit">حفظ كلمة المرور الجديدة</button>
            <a class="link" href="{{ route('dashboard') }}">العودة إلى لوحة التحكم</a>
        </div>
    </form>
</main>
</body>
</html>