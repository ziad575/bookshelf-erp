<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المستخدمون | BookShelf ERP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 30px 16px;
            background: #f1f4f8;
            color: #172033;
            font-family: Arial, Tahoma, sans-serif;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        h1 { margin: 0 0 7px; font-size: 27px; }
        .muted { color: #718096; }
        .card {
            overflow: hidden;
            background: #fff;
            border: 1px solid #dce3ed;
            border-radius: 14px;
            box-shadow: 0 10px 28px rgba(31, 45, 61, .06);
        }
        .button {
            display: inline-block;
            padding: 9px 13px;
            border: 0;
            border-radius: 8px;
            background: #294eaa;
            color: #fff;
            text-decoration: none;
            cursor: pointer;
            font: inherit;
        }
        .button.secondary { background: #edf1f7; color: #24324a; }
        .button.danger { background: #fff1e7; color: #9a4b00; }
        .button.success { background: #e9f7ed; color: #176b36; }
        .alert {
            margin-bottom: 16px;
            padding: 12px 14px;
            border: 1px solid #8fd5a7;
            border-radius: 8px;
            background: #effaf2;
            color: #176b36;
        }
        .alert.error {
            border-color: #f0b7b7;
            background: #fff4f4;
            color: #9b1c1c;
        }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 950px; }
        th, td {
            padding: 13px 15px;
            border-bottom: 1px solid #e7ecf2;
            text-align: right;
            vertical-align: middle;
        }
        th { background: #f7f9fc; color: #53627a; }
        tbody tr:last-child td { border-bottom: 0; }
        .badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 13px;
        }
        .badge.role { background: #e9f0ff; color: #294eaa; }
        .badge.active { background: #e9f7ed; color: #176b36; }
        .badge.inactive { background: #fff1e7; color: #9a4b00; }
        .actions { display: flex; align-items: center; gap: 7px; }
        .actions form { margin: 0; }
        .empty { padding: 25px; text-align: center; color: #718096; }
        .pagination { padding: 15px; }
        .filters { display: grid; grid-template-columns: 2fr repeat(3, minmax(140px, 1fr)) auto auto; gap: 10px; padding: 16px; border-bottom: 1px solid #e7ecf2; }
        .filters input, .filters select { width: 100%; min-height: 40px; padding: 8px 10px; border: 1px solid #ccd4e0; border-radius: 8px; background: #fff; color: #172033; font: inherit; }
        .results { padding: 10px 16px; color: #718096; font-size: 13px; }
        @media (max-width: 600px) {
            .header { align-items: flex-start; flex-direction: column; }
            .filters { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>
<main class="container">
    <header class="header">
        <div>
            <h1>المستخدمون</h1>
            <div class="muted">إدارة حسابات المديرين والموظفين وفروعهم وحالتهم</div>
        </div>

        <div>
            <a class="button secondary" href="{{ route('dashboard') }}">لوحة التحكم</a>
            <a class="button secondary" href="{{ route('users.export', request()->only(['search', 'role', 'branch_id', 'status'])) }}">تنزيل CSV</a>
            <a class="button" href="{{ route('users.create') }}">إضافة مستخدم</a>
        </div>
    </header>

    @if (session('success'))
        <div class="alert">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert error">{{ session('error') }}</div>
    @endif

    <section class="card">
        <form class="filters" method="GET" action="{{ route('users.index') }}">
            <input type="search" name="search" value="{{ $search }}" placeholder="ابحث بالاسم أو البريد الإلكتروني">
            <select name="role" aria-label="تصفية حسب الدور">
                <option value="">كل الأدوار</option>
                <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>مدير النظام</option>
                <option value="staff" @selected(($filters['role'] ?? '') === 'staff')>موظف</option>
            </select>
            <select name="branch_id" aria-label="تصفية حسب الفرع">
                <option value="">كل الفروع</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) ($filters['branch_id'] ?? '') === (string) $branch->id)>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>
            <select name="status" aria-label="تصفية حسب الحالة">
                <option value="">كل الحالات</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>نشط</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>موقوف</option>
            </select>
            <button class="button" type="submit">تصفية</button>
            <a class="button secondary" href="{{ route('users.index') }}">مسح</a>
        </form>
        <div class="results">عدد النتائج في هذه الصفحة: {{ $users->count() }} من إجمالي {{ $users->total() }}</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>البريد الإلكتروني</th>
                        <th>الدور</th>
                        <th>الفرع</th>
                        <th>الحالة</th>
                        <th>تاريخ إنشاء الحساب</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                <span class="badge role">
                                    {{ $user->role === 'admin' ? 'مدير النظام' : 'موظف' }}
                                </span>
                            </td>
                            <td>{{ $user->branch?->name ?? 'كل الفروع / غير محدد' }}</td>
                            <td>
                                @if ($user->is_active)
                                    <span class="badge active">نشط</span>
                                @else
                                    <span class="badge inactive">موقوف</span>
                                @endif
                            </td>
                            <td>{{ $user->created_at->format('Y-m-d') }}</td>
                            <td>
                                <div class="actions">
                                    @if ((int) $user->id !== (int) auth()->id())
                                        <a class="button secondary"
                                           href="{{ route('users.edit', $user) }}">
                                            تعديل
                                        </a>

                                        <form method="POST"
                                              action="{{ route('users.status', $user) }}">
                                            @csrf
                                            @method('PATCH')

                                            @if ($user->is_active)
                                                <button class="button danger" type="submit">
                                                    إيقاف
                                                </button>
                                            @else
                                                <button class="button success" type="submit">
                                                    تفعيل
                                                </button>
                                            @endif
                                        </form>
                                    @else
                                        المستخدم الحالي
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">لا يوجد مستخدمون يطابقون الفلاتر المحددة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="pagination">
                {{ $users->links() }}
            </div>
        @endif
    </section>
</main>
</body>
</html>
