<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::in(['admin', 'staff'])],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $search = trim($filters['search'] ?? '');

        $users = User::query()
            ->with('branch')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($userQuery) use ($search) {
                    $userQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(isset($filters['role']), fn ($query) => $query->where('role', $filters['role']))
            ->when(isset($filters['branch_id']), fn ($query) => $query->where('branch_id', $filters['branch_id']))
            ->when(isset($filters['status']), fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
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

    public function create(): View
    {
        $branches = Branch::orderBy('name')->get();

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
                'exists:branches,id',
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

        $branches = Branch::orderBy('name')->get();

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
                'exists:branches,id',
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (
            $user->role === 'admin'
            && $user->is_active
            && $validated['role'] !== 'admin'
            && User::where('role', 'admin')->where('is_active', true)->count() <= 1
        ) {
            return back()
                ->withErrors(['role' => 'لا يمكن تغيير دور آخر مدير نشط.'])
                ->withInput();
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->forceFill([
            'role' => $validated['role'],
            'branch_id' => $validated['role'] === 'staff'
                ? $validated['branch_id']
                : null,
        ])->save();

        return redirect()
            ->route('users.index')
            ->with('success', 'تم تحديث بيانات المستخدم بنجاح.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ((int) $user->id === (int) auth()->id()) {
            abort(403, 'لا يمكنك إيقاف حسابك الحالي.');
        }

        if (
            $user->role === 'admin'
            && $user->is_active
            && User::where('role', 'admin')->where('is_active', true)->count() <= 1
        ) {
            return redirect()
                ->route('users.index')
                ->with('error', 'لا يمكن إيقاف آخر مدير نشط.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $message = $user->is_active
            ? 'تم تفعيل حساب المستخدم.'
            : 'تم إيقاف حساب المستخدم.';

        return redirect()
            ->route('users.index')
            ->with('success', $message);
    }
}
