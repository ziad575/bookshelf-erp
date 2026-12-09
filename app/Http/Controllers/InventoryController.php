<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Book;
use App\Models\InventoryMovement;
use App\Models\ReorderLevel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $user = $request->user();
        $isStaff = $user->role === 'staff';

        if ($isStaff) {
            if (!$user->branch_id) {
                abort(403, 'لم يتم ربط حسابك بفرع.');
            }

            if (
                isset($validated['branch_id'])
                && (int) $validated['branch_id'] !== (int) $user->branch_id
            ) {
                abort(403, 'لا يمكنك عرض مخزون فرع آخر.');
            }

            $branches = Branch::query()
                ->where('is_active', true)
                ->whereKey($user->branch_id)
                ->orderBy('name')
                ->get();

            if ($branches->isEmpty()) {
                abort(403, 'الفرع المرتبط بحسابك غير نشط.');
            }

            $selectedBranch = $branches->first();
        } else {
            $branches = Branch::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            $requestedBranchId = $validated['branch_id'] ?? $branches->first()?->id;

            $selectedBranch = $branches->firstWhere('id', (int) $requestedBranchId)
                ?? $branches->first();
        }

        $branchId = $selectedBranch?->id;

        $availableBooks = Book::query()
            ->where('is_active', true)
            ->orderBy('title')
            ->get(['id', 'title']);

        $books = Book::query()
            ->where('is_active', true)
            ->with([
                'reorderLevels' => function ($query) use ($branchId) {
                    $query->where('branch_id', $branchId);
                },
            ])
            ->withSum([
                'inventoryMovements as stock_on_hand' => function ($query) use ($branchId) {
                    $query->where('branch_id', $branchId);
                },
            ], 'quantity_change')
            ->orderBy('title')
            ->paginate(15)
            ->withQueryString();

        $movements = InventoryMovement::query()
            ->with(['book', 'createdBy'])
            ->where('branch_id', $branchId ?? 0)
            ->latest()
            ->paginate(15, ['*'], 'movement_page')
            ->withQueryString();

        return view('inventory.index', [
            'branches' => $branches,
            'selectedBranch' => $selectedBranch,
            'availableBooks' => $availableBooks,
            'books' => $books,
            'movements' => $movements,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'branch_id' => ['required', 'integer', 'exists:branches,id'],
                'book_id' => ['required', 'integer', 'exists:books,id'],
                'movement_type' => ['required', 'in:opening,adjustment'],
                'direction' => ['required', 'in:add,remove'],
                'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
                'note' => ['required', 'string', 'max:1000'],
            ],
            [
                'branch_id.required' => 'اختر الفرع.',
                'book_id.required' => 'اختر الكتاب.',
                'movement_type.required' => 'اختر نوع الحركة.',
                'direction.required' => 'اختر اتجاه الحركة.',
                'quantity.required' => 'أدخل الكمية.',
                'quantity.integer' => 'يجب أن تكون الكمية عددًا صحيحًا.',
                'quantity.min' => 'يجب أن تكون الكمية واحدًا على الأقل.',
                'note.required' => 'اكتب سبب الحركة.',
            ]
        );

        DB::transaction(function () use ($validated): void {
            $branch = Branch::query()
                ->lockForUpdate()
                ->findOrFail($validated['branch_id']);

            $book = Book::query()
                ->lockForUpdate()
                ->findOrFail($validated['book_id']);

            if (!$branch->is_active) {
                throw ValidationException::withMessages([
                    'branch_id' => 'هذا الفرع متوقف.',
                ]);
            }

            if (!$book->is_active) {
                throw ValidationException::withMessages([
                    'book_id' => 'هذا الكتاب متوقف.',
                ]);
            }

            $movementQuery = InventoryMovement::query()
                ->where('branch_id', $branch->id)
                ->where('book_id', $book->id);

            if (
                $validated['movement_type'] === InventoryMovement::TYPE_OPENING
                && $validated['direction'] !== 'add'
            ) {
                throw ValidationException::withMessages([
                    'direction' => 'الرصيد الافتتاحي يجب أن يزيد المخزون.',
                ]);
            }

            if (
                $validated['movement_type'] === InventoryMovement::TYPE_OPENING
                && $movementQuery->exists()
            ) {
                throw ValidationException::withMessages([
                    'movement_type' => 'لهذا الكتاب حركة سابقة في هذا الفرع؛ استخدم التسوية.',
                ]);
            }

            $currentBalance = (int) $movementQuery->sum('quantity_change');

            $quantityChange = $validated['direction'] === 'add'
                ? (int) $validated['quantity']
                : -((int) $validated['quantity']);

            if ($currentBalance + $quantityChange < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "لا يمكن سحب هذه الكمية. المتوفر حاليًا: {$currentBalance}.",
                ]);
            }

            InventoryMovement::create([
                'branch_id' => $branch->id,
                'book_id' => $book->id,
                'movement_type' => $validated['movement_type'],
                'quantity_change' => $quantityChange,
                'reference_type' => $validated['movement_type'] === InventoryMovement::TYPE_OPENING
                    ? 'opening_balance'
                    : 'manual_adjustment',
                'reference_id' => null,
                'created_by' => auth()->id(),
                'note' => $validated['note'],
            ]);
        });

        return redirect()
            ->route('inventory.index', ['branch_id' => $validated['branch_id']])
            ->with('success', 'تم تسجيل حركة المخزون بنجاح.');
    }

    public function saveReorderLevel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'minimum_quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        $branch = Branch::query()
            ->where('is_active', true)
            ->findOrFail($validated['branch_id']);

        $book = Book::query()
            ->where('is_active', true)
            ->findOrFail($validated['book_id']);

        ReorderLevel::updateOrCreate(
            [
                'branch_id' => $branch->id,
                'book_id' => $book->id,
            ],
            [
                'minimum_quantity' => $validated['minimum_quantity'],
            ]
        );

        return redirect()
            ->route('inventory.index', ['branch_id' => $branch->id])
            ->with('success', 'تم حفظ حد إعادة الطلب.');
    }
}