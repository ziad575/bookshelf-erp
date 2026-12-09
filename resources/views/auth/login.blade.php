<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            background: #f1f4f8;
            color: #172033;
            font-family: Arial, Tahoma, sans-serif;
        }
        .card {
            width: 100%;
            max-width: 430px;
            padding: 28px;
            background: #fff;
            border: 1px solid #dce3ed;
            border-radius: 15px;
            box-shadow: 0 12px 32px rgba(31, 45, 61, .08);
        }
        h1 { margin: 0 0 8px; font-size: 25px; }
        .muted { margin-bottom: 24px; color: #718096; }
        label { display: block; margin: 16px 0 7px; font-weight: 600; }
        input[type="email"], input[type="password"] {
            width: 100%;
            min-height: 44px;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font: inherit;
        }
        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 16px 0;
            color: #53627a;
        }
        .remember input { width: auto; }
        button {
            width: 100%;
            min-height: 44px;
            border: 0;
            border-radius: 8px;
            background: #294eaa;
            color: white;
            cursor: pointer;
            font: inherit;
            font-weight: 600;
        }
        .errors, .success {
            margin-bottom: 16px;
            padding: 11px 13px;
            border-radius: 8px;
        }
        .errors {
            border: 1px solid #f0b7b7;
            background: #fff4f4;
            color: #9b1c1c;
        }
        .success {
            border: 1px solid #8fd5a7;
            background: #effaf2;
            color: #176b36;
        }
        .error { margin-top: 6px; color: #b42318; font-size: 13px; }
    </style>
</head>
<body>
<main class="card">
    <h1>BookShelf ERP</h1>
    <div class="muted">سجّل الدخول للمتابعة إلى النظام.</div>

    @if (session('success'))
        <div class="success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="errors">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <label for="email">البريد الإلكتروني</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}"
               autocomplete="username" required autofocus>
        @error('email')
            <div class="error">{{ $message }}</div>
        @enderror

        <label for="password">كلمة المرور</label>
        <input id="password" name="password" type="password"
               autocomplete="current-password" required>
        @error('password')
            <div class="error">{{ $message }}</div>
        @enderror

        <label class="remember">
            <input type="checkbox" name="remember" value="1">
            تذكرني على هذا الجهاز
        </label>

        <button type="submit">تسجيل الدخول</button>
    </form>
</main>
</body>
</html>