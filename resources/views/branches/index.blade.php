<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الفروع | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 30px 16px; background: #f1f4f8; color: #172033; font-family: Arial, Tahoma, sans-serif; }
        .container { width: min(1120px, 100%); margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 15px; margin-bottom: 20px; }
        h1 { margin: 0 0 7px; font-size: 27px; }
        h2 { margin: 0 0 15px; font-size: 19px; }
        .muted { color: #718096; }
        .card { margin-bottom: 16px; padding: 20px; background: #fff; border: 1px solid #dce3ed; border-radius: 14px; box-shadow: 0 10px 28px rgba(31, 45, 61, .06); }
        .button { display: inline-block; padding: 9px 13px; border: 0; border-radius: 8px; background: #294eaa; color: #fff; text-decoration: none; cursor: pointer; font: inherit; }
        .button.secondary { background: #edf1f7; color: #24324a; }
        .button.warning { background: #fff1e7; color: #9a4b00; }
        .button.success { background: #e9f7ed; color: #176b36; }
        .alert { margin-bottom: 16px; padding: 12px 14px; border: 1px solid #8fd5a7; border-radius: 8px; background: #effaf2; color: #176b36; }
        .alert.error { border-color: #f0b7b7; background: #fff4f4; color: #9b1c1c; }
        .grid { display: grid; grid-template-columns: 1fr 2fr 1fr auto; align-items: end; gap: 12px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; }
        input { width: 100%; min-height: 40px; padding: 8px 10px; border: 1px solid #ccd4e0; border-radius: 8px; color: #172033; font: inherit; }
        .error-text { margin: 5px 0 0; color: #b42318; font-size: 13px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 850px; }
        th, td { padding: 12px 9px; border-bottom: 1px solid #e7ecf2; text-align: right; vertical-align: middle; }
        th { background: #f7f9fc; color: #53627a; }
        tbody tr:last-child td { border-bottom: 0; }
        .badge { display: inline-block; padding: 5px 9px; border-radius: 20px; font-size: 13px; }
        .badge.active { background: #e9f7ed; color: #176b36; }
        .badge.inactive { background: #fff1e7; color: #9a4b00; }
        .actions { display: flex; align-items: center; gap: 7px; }
        .actions form { margin: 0; }
        .empty { padding: 25px; text-align: center; color: #718096; }
        @media (max-width: 760px) {
            .header { align-items: flex-start; flex-direction: column; }
            .grid { grid-template-columns: 1fr 1fr; }
            .card { padding: 15px; }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>إدارة الفروع</h1>
            <div class="muted">إضافة الفروع وتحديث بياناتها وحالتها التشغيلية</div>
        </div>
        <a class="button secondary" href="{{ route('dashboard') }}">لوحة التحكم</a>
    </header>

    @if (session('success'))
        <div class="alert">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert error">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <section class="card">
        <h2>إضافة فرع</h2>
        <form method="POST" action="{{ route('branches.store') }}">
            @csrf
            <div class="grid">
                <div>
                    <label for="code">رمز الفرع *</label>
                    <input id="code" name="code" value="{{ old('code') }}" maxlength="10" placeholder="مثال: ZARQA" required>
                </div>
                <div>
                    <label for="name">اسم الفرع *</label>
                    <input id="name" name="name" value="{{ old('name') }}" maxlength="255" required>
                </div>
                <div>
                    <label for="city">المدينة *</label>
                    <input id="city" name="city" value="{{ old('city') }}" maxlength="255" required>
                </div>
                <button class="button" type="submit">إضافة الفرع</button>
            </div>
        </form>
        @error('code') <div class="error-text">{{ $message }}</div> @enderror
        @error('name') <div class="error-text">{{ $message }}</div> @enderror
        @error('city') <div class="error-text">{{ $message }}</div> @enderror
        <p class="muted">رمز الفرع يُحفظ بأحرف إنجليزية كبيرة وأرقام وشرطة.</p>
    </section>

    <section class="card">
        <h2>الفروع المسجلة</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>الرمز</th>
                        <th>اسم الفرع</th>
                        <th>المدينة</th>
                        <th>الموظفون النشطون</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($branches as $branch)
                    <tr>
                        <td>
                            <form id="branch-update-{{ $branch->id }}" method="POST" action="{{ route('branches.update', $branch) }}">
                                @csrf
                                @method('PUT')
                            </form>
                            <input form="branch-update-{{ $branch->id }}" name="code" value="{{ $branch->code }}" maxlength="10" aria-label="رمز {{ $branch->name }}" required>
                        </td>
                        <td><input form="branch-update-{{ $branch->id }}" name="name" value="{{ $branch->name }}" maxlength="255" aria-label="اسم {{ $branch->name }}" required></td>
                        <td><input form="branch-update-{{ $branch->id }}" name="city" value="{{ $branch->city }}" maxlength="255" aria-label="مدينة {{ $branch->name }}" required></td>
                        <td>{{ $branch->active_users_count }}</td>
                        <td>
                            @if ($branch->is_active)
                                <span class="badge active">نشط</span>
                            @else
                                <span class="badge inactive">متوقف</span>
                            @endif
                        </td>
                        <td>
                            <div class="actions">
                                <button class="button secondary" type="submit" form="branch-update-{{ $branch->id }}">حفظ</button>
                                <form method="POST" action="{{ route('branches.status', $branch) }}" onsubmit="return confirm('{{ $branch->is_active ? 'هل تريد إيقاف هذا الفرع؟' : 'هل تريد تفعيل هذا الفرع؟' }}')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="button {{ $branch->is_active ? 'warning' : 'success' }}" type="submit">
                                        {{ $branch->is_active ? 'إيقاف' : 'تفعيل' }}
                                    </button>
                                </form>
                                @if ($branch->is_active)
                                    <a class="button secondary" href="{{ route('inventory.index', ['branch_id' => $branch->id]) }}">المخزون</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">لا توجد فروع مسجلة.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
