<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Branch;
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
            'stock_search' => ['nullable', 'string', 'max:150'],
            'movement_search' => ['nullable', 'string', 'max:150'],
            'movement_book_id' => ['nullable', 'integer', 'exists:books,id'],
            'movement_type' => ['nullable', 'in:opening,purchase_receipt,sale,return,adjustment,transfer_out,transfer_in'],
            'movement_from_date' => ['nullable', 'date'],
            'movement_to_date' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        $isStaff = $user->role === 'staff';
        $isAdmin = $user->role === 'admin';

        if ($isStaff) {
            if (! $user->branch_id) {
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
        $stockSearch = trim($validated['stock_search'] ?? '');
        $movementSearch = trim($validated['movement_search'] ?? '');

        $availableBooks = Book::query()
            ->where('is_active', true)
            ->orderBy('title')
            ->get(['id', 'title']);

        $books = Book::query()
            ->where(function ($query) use ($branchId) {
                $query->where('is_active', true)
                    ->when($branchId !== null, function ($bookQuery) use ($branchId) {
                        $bookQuery->orWhereHas('inventoryMovements', function ($movementQuery) use ($branchId) {
                            $movementQuery->where('branch_id', $branchId);
                        });
                    });
            })
            ->when($stockSearch !== '', function ($query) use ($stockSearch) {
                $query->where(function ($bookQuery) use ($stockSearch) {
                    $bookQuery
                        ->where('title', 'like', "%{$stockSearch}%")
                        ->orWhere('isbn', 'like', "%{$stockSearch}%");
                });
            })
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

        $movementsQuery = InventoryMovement::query()
            ->with(['book', 'createdBy'])
            ->where('branch_id', $branchId ?? 0)
            ->when($movementSearch !== '', function ($query) use ($movementSearch) {
                $query->where(function ($searchQuery) use ($movementSearch) {
                    $searchQuery
                        ->where('note', 'like', "%{$movementSearch}%")
                        ->orWhereHas('book', function ($bookQuery) use ($movementSearch) {
                            $bookQuery
                                ->where('title', 'like', "%{$movementSearch}%")
                                ->orWhere('isbn', 'like', "%{$movementSearch}%");
                        });

                    if (ctype_digit($movementSearch)) {
                        $searchQuery->orWhere('reference_id', (int) $movementSearch);
                    }
                });
            })
            ->when(! empty($validated['movement_book_id']), fn ($query) => $query->where('book_id', $validated['movement_book_id']))
            ->when(! empty($validated['movement_type']), fn ($query) => $query->where('movement_type', $validated['movement_type']))
            ->when(! empty($validated['movement_from_date']), fn ($query) => $query->whereDate('created_at', '>=', $validated['movement_from_date']))
            ->when(! empty($validated['movement_to_date']), fn ($query) => $query->whereDate('created_at', '<=', $validated['movement_to_date']));

        $movements = $movementsQuery
            ->latest()
            ->paginate(15, ['*'], 'movement_page')
            ->withQueryString();

        return view('inventory.index', [
            'branches' => $branches,
            'selectedBranch' => $selectedBranch,
            'availableBooks' => $availableBooks,
            'books' => $books,
            'stockSearch' => $stockSearch,
            'movements' => $movements,
            'movementFilters' => $validated,
            'movementSearch' => $movementSearch,
            'isAdmin' => $isAdmin,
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

        DB::transaction(function () use ($validated, $request): void {
            $branch = Branch::query()
                ->lockForUpdate()
                ->findOrFail($validated['branch_id']);

            $book = Book::query()
                ->lockForUpdate()
                ->findOrFail($validated['book_id']);

            if (! $branch->is_active) {
                throw ValidationException::withMessages([
                    'branch_id' => 'هذا الفرع متوقف.',
                ]);
            }

            if (! $book->is_active) {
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
                'created_by' => $request->user()?->id,
                'note' => $validated['note'],
            ]);
        });

        return redirect()
            ->route('inventory.index', ['branch_id' => $validated['branch_id']])
            ->with('success', 'تم تسجيل حركة المخزون بنجاح.');
    }

    public function transfer(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'from_branch_id' => ['required', 'integer', 'exists:branches,id'],
                'to_branch_id' => ['required', 'integer', 'different:from_branch_id', 'exists:branches,id'],
                'transfer_book_id' => ['required', 'integer', 'exists:books,id'],
                'transfer_quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
                'transfer_note' => ['required', 'string', 'max:1000'],
            ],
            [
                'from_branch_id.required' => 'اختر الفرع المصدر.',
                'to_branch_id.required' => 'اختر الفرع المستقبِل.',
                'to_branch_id.different' => 'يجب أن يكون الفرع المستقبِل مختلفًا عن المصدر.',
                'transfer_book_id.required' => 'اختر الكتاب المراد نقله.',
                'transfer_quantity.required' => 'أدخل الكمية المراد نقلها.',
                'transfer_quantity.integer' => 'يجب أن تكون الكمية عددًا صحيحًا.',
                'transfer_quantity.min' => 'يجب أن تكون الكمية واحدًا على الأقل.',
                'transfer_note.required' => 'اكتب سبب النقل.',
            ]
        );

        if ((int) $validated['from_branch_id'] === (int) $validated['to_branch_id']) {
            throw ValidationException::withMessages([
                'to_branch_id' => 'اختر فرعًا مستقبِلًا مختلفًا عن الفرع المصدر.',
            ]);
        }

        DB::transaction(function () use ($validated, $request): void {
            $branchIds = [
                (int) $validated['from_branch_id'],
                (int) $validated['to_branch_id'],
            ];

            sort($branchIds);

            $lockedBranches = Branch::query()
                ->whereIn('id', $branchIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $fromBranch = $lockedBranches->get((int) $validated['from_branch_id']);
            $toBranch = $lockedBranches->get((int) $validated['to_branch_id']);

            if (! $fromBranch || ! $toBranch) {
                throw ValidationException::withMessages([
                    'from_branch_id' => 'تعذر العثور على أحد الفرعين.',
                ]);
            }

            if (! $fromBranch->is_active || ! $toBranch->is_active) {
                throw ValidationException::withMessages([
                    'to_branch_id' => 'يجب أن يكون الفرعان نشطين لإتمام النقل.',
                ]);
            }

            $book = Book::query()
                ->lockForUpdate()
                ->findOrFail($validated['transfer_book_id']);

            if (! $book->is_active) {
                throw ValidationException::withMessages([
                    'transfer_book_id' => 'هذا الكتاب متوقف.',
                ]);
            }

            $currentBalance = (int) InventoryMovement::query()
                ->where('branch_id', $fromBranch->id)
                ->where('book_id', $book->id)
                ->sum('quantity_change');

            $quantity = (int) $validated['transfer_quantity'];

            if ($currentBalance < $quantity) {
                throw ValidationException::withMessages([
                    'transfer_quantity' => "الكمية المتوفرة في {$fromBranch->name} هي {$currentBalance} فقط.",
                ]);
            }

            $outMovement = InventoryMovement::create([
                'branch_id' => $fromBranch->id,
                'book_id' => $book->id,
                'movement_type' => InventoryMovement::TYPE_TRANSFER_OUT,
                'quantity_change' => -$quantity,
                'reference_type' => 'branch_transfer',
                'reference_id' => null,
                'created_by' => $request->user()?->id,
                'note' => "نقل إلى {$toBranch->name}: {$validated['transfer_note']}",
            ]);

            $outMovement->update([
                'reference_id' => $outMovement->id,
            ]);

            InventoryMovement::create([
                'branch_id' => $toBranch->id,
                'book_id' => $book->id,
                'movement_type' => InventoryMovement::TYPE_TRANSFER_IN,
                'quantity_change' => $quantity,
                'reference_type' => 'branch_transfer',
                'reference_id' => $outMovement->id,
                'created_by' => $request->user()?->id,
                'note' => "نقل من {$fromBranch->name}: {$validated['transfer_note']}",
            ]);
        });

        return redirect()
            ->route('inventory.index', ['branch_id' => $validated['from_branch_id']])
            ->with('success', 'تم نقل المخزون بين الفرعين بنجاح.');
    }

    public function saveReorderLevel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'minimum_quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        $branch = DB::transaction(function () use ($validated): Branch {
            $branch = Branch::query()
                ->lockForUpdate()
                ->findOrFail($validated['branch_id']);

            if (! $branch->is_active) {
                throw ValidationException::withMessages([
                    'branch_id' => 'هذا الفرع متوقف.',
                ]);
            }

            $book = Book::query()
                ->lockForUpdate()
                ->findOrFail($validated['book_id']);

            if (! $book->is_active) {
                throw ValidationException::withMessages([
                    'book_id' => 'هذا الكتاب متوقف.',
                ]);
            }

            ReorderLevel::updateOrCreate(
                [
                    'branch_id' => $branch->id,
                    'book_id' => $book->id,
                ],
                [
                    'minimum_quantity' => $validated['minimum_quantity'],
                ]
            );

            return $branch;
        });

        return redirect()
            ->route('inventory.index', ['branch_id' => $branch->id])
            ->with('success', 'تم حفظ حد إعادة الطلب.');
    }
}
