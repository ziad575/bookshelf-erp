<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل المستخدم | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 30px 16px;
            background: #f1f4f8;
            color: #172033;
            font-family: Arial, Tahoma, sans-serif;
        }
        .container { max-width: 700px; margin: 0 auto; }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        h1 { margin: 0 0 7px; font-size: 26px; }
        h2 { margin: 0 0 18px; font-size: 19px; }
        .muted { color: #718096; }
        .card {
            padding: 22px;
            background: #fff;
            border: 1px solid #dce3ed;
            border-radius: 14px;
            box-shadow: 0 10px 28px rgba(31, 45, 61, .06);
        }
        label { display: block; margin: 15px 0 7px; font-weight: 600; }
        input, select {
            width: 100%;
            min-height: 43px;
            padding: 9px 11px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #fff;
            font: inherit;
        }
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
        .error { margin-top: 6px; color: #b42318; font-size: 13px; }
        .alert {
            margin-bottom: 16px;
            padding: 12px 14px;
            border: 1px solid #f0b7b7;
            border-radius: 8px;
            background: #fff4f4;
            color: #9b1c1c;
        }
        .hint { margin-top: 6px; color: #718096; font-size: 13px; }
        .actions { display: flex; gap: 10px; margin-top: 22px; }
        @media (max-width: 600px) {
            .header { align-items: flex-start; flex-direction: column; }
            .card { padding: 16px; }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>تعديل المستخدم</h1>
            <div class="muted">{{ $user->name }} — {{ $user->email }}</div>
        </div>

        <a class="button secondary" href="{{ route('users.index') }}">العودة إلى المستخدمين</a>
    </header>

    @if ($errors->any())
        <div class="alert">
            <strong>راجع البيانات التالية:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card">
        <h2>بيانات الحساب</h2>

        <form method="POST" action="{{ route('users.update', $user) }}">
            @csrf
            @method('PUT')

            <label for="name">الاسم *</label>
            <input id="name" name="name" type="text"
                   value="{{ old('name', $user->name) }}" required>
            @error('name') <div class="error">{{ $message }}</div> @enderror

            <label for="email">البريد الإلكتروني *</label>
            <input id="email" name="email" type="email"
                   value="{{ old('email', $user->email) }}" required>
            @error('email') <div class="error">{{ $message }}</div> @enderror

            <label for="role">الدور *</label>
            <select id="role" name="role" required>
                <option value="staff" @selected(old('role', $user->role) === 'staff')>موظف</option>
                <option value="admin" @selected(old('role', $user->role) === 'admin')>مدير النظام</option>
            </select>
            @error('role') <div class="error">{{ $message }}</div> @enderror

            <div id="branch-field">
                <label for="branch_id">الفرع *</label>
                <select id="branch_id" name="branch_id">
                    <option value="">اختر فرع الموظف</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}"
                            @selected(old('branch_id', $user->branch_id) == $branch->id)>
                            {{ $branch->name }}{{ $branch->is_active ? '' : ' (متوقف)' }}
                        </option>
                    @endforeach
                </select>
                <div class="hint">الموظف سيُربط بهذا الفرع.</div>
                @error('branch_id') <div class="error">{{ $message }}</div> @enderror
            </div>

            <label for="password">كلمة مرور جديدة</label>
            <input id="password" name="password" type="password" minlength="8"
                   autocomplete="new-password">
            <div class="hint">اترك الحقل فارغًا إذا كنت لا تريد تغيير كلمة المرور.</div>
            @error('password') <div class="error">{{ $message }}</div> @enderror

            <label for="password_confirmation">تأكيد كلمة المرور الجديدة</label>
            <input id="password_confirmation" name="password_confirmation"
                   type="password" minlength="8" autocomplete="new-password">

            <div class="actions">
                <button class="button" type="submit">حفظ التعديلات</button>
                <a class="button secondary" href="{{ route('users.index') }}">إلغاء</a>
            </div>
        </form>
    </section>
</main>

<script>
    const roleSelect = document.getElementById('role');
    const branchField = document.getElementById('branch-field');
    const branchSelect = document.getElementById('branch_id');

    function updateBranchField() {
        const isStaff = roleSelect.value === 'staff';

        branchField.style.display = isStaff ? 'block' : 'none';
        branchSelect.required = isStaff;

        if (!isStaff) {
            branchSelect.value = '';
        }
    }

    roleSelect.addEventListener('change', updateBranchField);
    updateBranchField();
</script>
</body>
</html>
