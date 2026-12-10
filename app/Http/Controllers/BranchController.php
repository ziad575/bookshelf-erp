<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(): View
    {
        $branches = Branch::query()
            ->withCount(['users as active_users_count' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get();

        return view('branches.index', compact('branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9-]+$/', Rule::unique('branches', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
        ], [
            'code.regex' => 'استخدم أحرفًا إنجليزية كبيرة أو أرقامًا أو شرطة في رمز الفرع.',
            'code.unique' => 'رمز الفرع مستخدم مسبقًا.',
        ]);

        Branch::create([
            ...$validated,
            'is_active' => true,
        ]);

        return redirect()
            ->route('branches.index')
            ->with('success', 'تمت إضافة الفرع بنجاح.');
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9-]+$/', Rule::unique('branches', 'code')->ignore($branch->id)],
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
        ], [
            'code.regex' => 'استخدم أحرفًا إنجليزية كبيرة أو أرقامًا أو شرطة في رمز الفرع.',
            'code.unique' => 'رمز الفرع مستخدم مسبقًا.',
        ]);

        $branch->update($validated);

        return redirect()
            ->route('branches.index')
            ->with('success', 'تم تحديث بيانات الفرع بنجاح.');
    }

    public function toggleStatus(Branch $branch): RedirectResponse
    {
        $result = DB::transaction(function () use ($branch): array {
            $lockedBranches = Branch::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $lockedBranch = $lockedBranches->firstWhere('id', $branch->id);

            if (! $lockedBranch) {
                abort(404);
            }

            if ($lockedBranch->is_active) {
                if ($lockedBranches->where('is_active', true)->count() <= 1) {
                    return ['error' => 'يجب إبقاء فرع نشط واحد على الأقل.'];
                }

                if (User::query()->where('branch_id', $lockedBranch->id)->where('is_active', true)->exists()) {
                    return ['error' => 'انقل الموظفين النشطين إلى فرع آخر أو أوقف حساباتهم قبل إيقاف هذا الفرع.'];
                }

                if (PurchaseOrder::query()
                    ->where('branch_id', $lockedBranch->id)
                    ->where('status', PurchaseOrder::STATUS_APPROVED)
                    ->exists()) {
                    return ['error' => 'أكمل استلام أوامر الشراء المعتمدة لهذا الفرع قبل إيقافه.'];
                }
            }

            $lockedBranch->update(['is_active' => ! $lockedBranch->is_active]);

            return ['active' => $lockedBranch->is_active];
        });

        if (isset($result['error'])) {
            return redirect()
                ->route('branches.index')
                ->with('error', $result['error']);
        }

        return redirect()
            ->route('branches.index')
            ->with('success', $result['active'] ? 'تم تفعيل الفرع.' : 'تم إيقاف الفرع.');
    }
}
