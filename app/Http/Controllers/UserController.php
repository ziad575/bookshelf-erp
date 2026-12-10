<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $search = trim($filters['search'] ?? '');

        $users = $this->filteredUsers($filters)
            ->with('branch')
            ->orderBy('name')
            ->paginate(15);

        $users->withQueryString();

        return view('users.index', [
            'users' => $users,
            'branches' => Branch::query()->orderBy('name')->get(),
            'filters' => $filters,
            'search' => $search,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);

        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, [
                'الاسم',
                'البريد الإلكتروني',
                'الدور',
                'الفرع',
                'الحالة',
                'تاريخ إنشاء الحساب',
            ], ',', '"', '\\');

            $this->filteredUsers($filters)
                ->with('branch')
                ->orderBy('name')
                ->chunk(500, function ($users) use ($output): void {
                    foreach ($users as $user) {
                        fputcsv($output, [
                            $this->safeCsvText($user->name),
                            $this->safeCsvText($user->email),
                            $user->role === 'admin' ? 'مدير النظام' : 'موظف',
                            $this->safeCsvText($user->branch?->name ?? ''),
                            $user->is_active ? 'نشط' : 'موقوف',
                            $user->created_at?->format('Y-m-d'),
                        ], ',', '"', '\\');
                    }
                });

            fclose($output);
        }, 'users-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** @return array<string, mixed> */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::in(['admin', 'staff'])],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function filteredUsers(array $filters): Builder
    {
        $search = trim($filters['search'] ?? '');

        return User::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $userQuery) use ($search): void {
                    $userQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(isset($filters['role']), fn (Builder $query) => $query->where('role', $filters['role']))
            ->when(isset($filters['branch_id']), fn (Builder $query) => $query->where('branch_id', $filters['branch_id']))
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'));
    }

    private function safeCsvText(string $value): string
    {
        return preg_match('/^[\p{Z}\s]*[=+\-@]/u', $value) === 1
            ? "'{$value}"
            : $value;
    }

    public function create(): View
    {
        $branches = Branch::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('users.create', compact('branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'branch_id' => [
                'nullable',
                'required_if:role,staff',
                'integer',
                Rule::exists('branches', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = new User;
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = Hash::make($validated['password']);

        $user->forceFill([
            'role' => $validated['role'],
            'branch_id' => $validated['role'] === 'staff'
                ? $validated['branch_id']
                : null,
            'is_active' => true,
        ])->save();

        return redirect()
            ->route('users.index')
            ->with('success', 'تم إنشاء حساب المستخدم بنجاح.');
    }

    public function edit(User $user): View
    {
        if ((int) $user->id === (int) auth()->id()) {
            abort(403, 'لا يمكنك تعديل حسابك من هذه الصفحة.');
        }

        $branches = Branch::query()
            ->where('is_active', true)
            ->when($user->branch_id, fn ($query) => $query->orWhereKey($user->branch_id))
            ->orderBy('name')
            ->get();

        return view('users.edit', compact('user', 'branches'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) auth()->id()) {
            abort(403, 'لا يمكنك تعديل حسابك من هذه الصفحة.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'branch_id' => [
                'nullable',
                'required_if:role,staff',
                'integer',
                Rule::exists('branches', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $activeAdmins = User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if (
                $lockedUser->role === 'admin'
                && $lockedUser->is_active
                && $validated['role'] !== 'admin'
                && $activeAdmins->count() <= 1
            ) {
                throw ValidationException::withMessages([
                    'role' => 'لا يمكن تغيير دور آخر مدير نشط.',
                ]);
            }

            $lockedUser->name = $validated['name'];
            $lockedUser->email = $validated['email'];

            if (! empty($validated['password'])) {
                $lockedUser->password = Hash::make($validated['password']);
            }

            $lockedUser->forceFill([
                'role' => $validated['role'],
                'branch_id' => $validated['role'] === 'staff'
                    ? $validated['branch_id']
                    : null,
            ])->save();
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'تم تحديث بيانات المستخدم بنجاح.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ((int) $user->id === (int) auth()->id()) {
            abort(403, 'لا يمكنك إيقاف حسابك الحالي.');
        }

        $result = DB::transaction(function () use ($user): array {
            $activeAdmins = User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if (
                $lockedUser->role === 'admin'
                && $lockedUser->is_active
                && $activeAdmins->count() <= 1
            ) {
                return ['error' => 'لا يمكن إيقاف آخر مدير نشط.'];
            }

            if (! $lockedUser->is_active && $lockedUser->role === 'staff') {
                $activeBranchExists = $lockedUser->branch_id !== null
                    && Branch::query()
                        ->whereKey($lockedUser->branch_id)
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->exists();

                if (! $activeBranchExists) {
                    return ['error' => 'انقل الموظف إلى فرع نشط قبل تفعيل حسابه.'];
                }
            }

            $lockedUser->is_active = ! $lockedUser->is_active;
            $lockedUser->save();

            return ['active' => $lockedUser->is_active];
        });

        if (isset($result['error'])) {
            return redirect()
                ->route('users.index')
                ->with('error', $result['error']);
        }

        $user->is_active = $result['active'];

        $message = $user->is_active
            ? 'تم تفعيل حساب المستخدم.'
            : 'تم إيقاف حساب المستخدم.';

        return redirect()
            ->route('users.index')
            ->with('success', $message);
    }
}
