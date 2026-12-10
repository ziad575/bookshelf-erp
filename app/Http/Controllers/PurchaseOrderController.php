<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Branch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): View
    {
        return $this->renderIndex($request);
    }

    public function edit(Request $request, PurchaseOrder $purchaseOrder): View
    {
        abort_unless($purchaseOrder->status === PurchaseOrder::STATUS_DRAFT, 404);
        $purchaseOrder->loadMissing('items.book');

        return $this->renderIndex($request, $purchaseOrder);
    }

    private function renderIndex(Request $request, ?PurchaseOrder $editingOrder = null): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:draft,approved,received,closed,cancelled'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'suggested_book_id' => ['nullable', 'integer', 'exists:books,id'],
            'suggested_quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ]);

        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? '';

        $branches = Branch::query()
            ->where(function ($query) use ($editingOrder) {
                $query->where('is_active', true);

                if ($editingOrder !== null) {
                    $query->orWhereKey($editingOrder->branch_id);
                }
            })
            ->orderBy('name')
            ->get();

        $books = Book::query()
            ->where(function ($query) use ($editingOrder) {
                $query->where('is_active', true);

                if ($editingOrder !== null) {
                    $query->orWhereIn('id', $editingOrder->items->pluck('book_id'));
                }
            })
            ->orderBy('title')
            ->get(['id', 'title', 'isbn', 'cost_price_fils']);

        $suppliers = Supplier::query()
            ->where(function ($query) use ($editingOrder) {
                $query->where('is_active', true);

                if ($editingOrder !== null) {
                    $query->orWhereKey($editingOrder->supplier_id);
                }
            })
            ->orderBy('name')
            ->get();

        $prefillBranchId = null;

        if (isset($validated['branch_id'])
            && $branches->contains('id', (int) $validated['branch_id'])) {
            $prefillBranchId = (int) $validated['branch_id'];
        }

        $suggestedBook = isset($validated['suggested_book_id'])
            ? $books->firstWhere('id', (int) $validated['suggested_book_id'])
            : null;

        $suggestedItem = null;

        if ($suggestedBook && isset($validated['suggested_quantity'])) {
            $suggestedItem = [
                'book_id' => $suggestedBook->id,
                'quantity_ordered' => (int) $validated['suggested_quantity'],
                'unit_cost_jod' => number_format(
                    $suggestedBook->cost_price_fils / 1000,
                    3,
                    '.',
                    ''
                ),
            ];
        }

        $purchaseOrders = PurchaseOrder::query()
            ->with(['supplier', 'branch', 'items.book', 'cancelledBy'])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($orderQuery) use ($search) {
                    $orderQuery
                        ->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                            $supplierQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('items', function ($itemQuery) use ($search) {
                            $itemQuery->whereHas('book', function ($bookQuery) use ($search) {
                                $bookQuery
                                    ->where('title', 'like', "%{$search}%")
                                    ->orWhere('isbn', 'like', "%{$search}%");
                            });
                        });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('purchase-orders.index', [
            'purchaseOrders' => $purchaseOrders,
            'suppliers' => $suppliers,
            'branches' => $branches,
            'books' => $books,
            'search' => $search,
            'status' => $status,
            'prefillBranchId' => $prefillBranchId,
            'suggestedItem' => $suggestedItem,
            'editingOrder' => $editingOrder,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
                'branch_id' => ['required', 'integer', 'exists:branches,id'],
                'ordered_at' => ['required', 'date'],
                'expected_at' => ['nullable', 'date', 'after_or_equal:ordered_at'],
                'notes' => ['nullable', 'string', 'max:2000'],
                'items' => ['required', 'array', 'min:1', 'max:50'],
                'items.*' => ['required', 'array:book_id,quantity_ordered,unit_cost_jod'],
                'items.*.book_id' => ['required', 'integer', 'distinct', 'exists:books,id'],
                'items.*.quantity_ordered' => ['required', 'integer', 'min:1', 'max:1000000'],
                'items.*.unit_cost_jod' => [
                    'required',
                    'decimal:0,3',
                    'min:0',
                    'max:999999.999',
                ],
            ],
            [
                'supplier_id.required' => 'اختر المورد.',
                'branch_id.required' => 'اختر الفرع المستلم.',
                'ordered_at.required' => 'حدد تاريخ الطلب.',
                'expected_at.after_or_equal' => 'تاريخ الوصول المتوقع يجب ألا يسبق تاريخ الطلب.',
                'items.required' => 'أضف كتابًا واحدًا على الأقل إلى الطلب.',
                'items.min' => 'أضف كتابًا واحدًا على الأقل إلى الطلب.',
                'items.*.book_id.required' => 'اختر كتابًا لكل بند.',
                'items.*.book_id.distinct' => 'لا تكرر الكتاب في أكثر من بند.',
                'items.*.quantity_ordered.required' => 'أدخل الكمية المطلوبة.',
                'items.*.quantity_ordered.min' => 'يجب أن تكون الكمية واحدًا على الأقل.',
                'items.*.unit_cost_jod.required' => 'أدخل تكلفة الوحدة.',
            ]
        );

        $purchaseOrder = DB::transaction(function () use ($validated): PurchaseOrder {
            $supplier = Supplier::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->find($validated['supplier_id']);

            if (! $supplier) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'المورد المحدد غير نشط أو غير موجود.',
                ]);
            }

            $branch = Branch::query()
                ->where('is_active', true)
                ->lockForUpdate()
                ->find($validated['branch_id']);

            if (! $branch) {
                throw ValidationException::withMessages([
                    'branch_id' => 'الفرع المحدد غير نشط أو غير موجود.',
                ]);
            }

            $purchaseOrder = PurchaseOrder::create([
                'order_number' => 'TMP-'.Str::upper(Str::random(24)),
                'supplier_id' => $supplier->id,
                'branch_id' => $branch->id,
                'status' => PurchaseOrder::STATUS_DRAFT,
                'ordered_at' => $validated['ordered_at'],
                'expected_at' => $validated['expected_at'] ?? null,
                'created_by' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $purchaseOrder->update([
                'order_number' => sprintf(
                    'PO-%s-%06d',
                    now()->format('Y'),
                    $purchaseOrder->id
                ),
            ]);

            foreach ($validated['items'] as $itemData) {
                $book = Book::query()
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->find($itemData['book_id']);

                if (! $book) {
                    throw ValidationException::withMessages([
                        'items' => 'أحد الكتب المختارة غير نشط أو غير موجود.',
                    ]);
                }

                PurchaseOrderItem::create([
                    'purchase_order_id' => $purchaseOrder->id,
                    'book_id' => $book->id,
                    'quantity_ordered' => $itemData['quantity_ordered'],
                    'quantity_received' => 0,
                    'unit_cost_fils' => $this->jodToFils($itemData['unit_cost_jod']),
                ]);
            }

            return $purchaseOrder;
        });

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', "تم حفظ المسودة {$purchaseOrder->order_number}.");
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $validated = $request->validate(
            [
                'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
                'branch_id' => ['required', 'integer', 'exists:branches,id'],
                'ordered_at' => ['required', 'date'],
                'expected_at' => ['nullable', 'date', 'after_or_equal:ordered_at'],
                'notes' => ['nullable', 'string', 'max:2000'],
                'items' => ['required', 'array', 'min:1', 'max:50'],
                'items.*' => ['required', 'array:book_id,quantity_ordered,unit_cost_jod'],
                'items.*.book_id' => ['required', 'integer', 'distinct', 'exists:books,id'],
                'items.*.quantity_ordered' => ['required', 'integer', 'min:1', 'max:1000000'],
                'items.*.unit_cost_jod' => ['required', 'decimal:0,3', 'min:0', 'max:999999.999'],
            ],
            [
                'supplier_id.required' => 'اختر المورد.',
                'branch_id.required' => 'اختر الفرع المستلم.',
                'ordered_at.required' => 'حدد تاريخ الطلب.',
                'expected_at.after_or_equal' => 'تاريخ الوصول المتوقع يجب ألا يسبق تاريخ الطلب.',
                'items.required' => 'أضف كتابًا واحدًا على الأقل إلى الطلب.',
                'items.min' => 'أضف كتابًا واحدًا على الأقل إلى الطلب.',
                'items.*.book_id.required' => 'اختر كتابًا لكل بند.',
                'items.*.book_id.distinct' => 'لا تكرر الكتاب في أكثر من بند.',
                'items.*.quantity_ordered.required' => 'أدخل الكمية المطلوبة.',
                'items.*.quantity_ordered.min' => 'يجب أن تكون الكمية واحدًا على الأقل.',
                'items.*.unit_cost_jod.required' => 'أدخل تكلفة الوحدة.',
            ]
        );

        DB::transaction(function () use ($validated, $purchaseOrder): void {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->id);

            if ($order->status !== PurchaseOrder::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'order' => 'يمكن تعديل المسودة فقط وقبل اعتمادها.',
                ]);
            }

            $supplier = Supplier::query()
                ->whereKey($validated['supplier_id'])
                ->where(function ($query) use ($order, $validated) {
                    $query->where('is_active', true);

                    if ((int) $validated['supplier_id'] === (int) $order->supplier_id) {
                        $query->orWhereKey($order->supplier_id);
                    }
                })
                ->lockForUpdate()
                ->first();

            if (! $supplier) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'المورد المحدد غير نشط أو غير موجود.',
                ]);
            }

            $branch = Branch::query()
                ->whereKey($validated['branch_id'])
                ->where(function ($query) use ($order, $validated) {
                    $query->where('is_active', true);

                    if ((int) $validated['branch_id'] === (int) $order->branch_id) {
                        $query->orWhereKey($order->branch_id);
                    }
                })
                ->lockForUpdate()
                ->first();

            if (! $branch) {
                throw ValidationException::withMessages([
                    'branch_id' => 'الفرع المحدد غير نشط أو غير موجود.',
                ]);
            }

            $existingBookIds = $order->items()->pluck('book_id');
            $bookIds = collect($validated['items'])->pluck('book_id')->unique();
            $books = Book::query()
                ->whereIn('id', $bookIds)
                ->where(function ($query) use ($existingBookIds) {
                    $query->where('is_active', true)
                        ->orWhereIn('id', $existingBookIds);
                })
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($books->count() !== $bookIds->count()) {
                throw ValidationException::withMessages([
                    'items' => 'أحد الكتب المختارة غير نشط أو غير موجود.',
                ]);
            }

            $order->update([
                'supplier_id' => $supplier->id,
                'branch_id' => $branch->id,
                'ordered_at' => $validated['ordered_at'],
                'expected_at' => $validated['expected_at'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $order->items()->delete();

            foreach ($validated['items'] as $itemData) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'book_id' => $itemData['book_id'],
                    'quantity_ordered' => $itemData['quantity_ordered'],
                    'quantity_received' => 0,
                    'unit_cost_fils' => $this->jodToFils($itemData['unit_cost_jod']),
                ]);
            }
        });

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', "تم تحديث المسودة {$purchaseOrder->order_number}.");
    }

    public function print(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load(['supplier', 'branch', 'items.book', 'cancelledBy']);

        return view('purchase-orders.print', [
            'purchaseOrder' => $purchaseOrder,
        ]);
    }

    public function approve(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        DB::transaction(function () use ($purchaseOrder): void {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->id);

            if ($order->status !== PurchaseOrder::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'order' => 'يمكن اعتماد المسودة فقط.',
                ]);
            }

            $supplier = Supplier::query()
                ->lockForUpdate()
                ->findOrFail($order->supplier_id);

            if (! $supplier->is_active) {
                throw ValidationException::withMessages([
                    'order' => 'لا يمكن اعتماد الطلب لأن المورد متوقف.',
                ]);
            }

            $branch = Branch::query()
                ->lockForUpdate()
                ->findOrFail($order->branch_id);

            if (! $branch->is_active) {
                throw ValidationException::withMessages([
                    'order' => 'لا يمكن اعتماد الطلب لأن الفرع المستلم متوقف.',
                ]);
            }

            $items = $order->items()
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'order' => 'لا يمكن اعتماد طلب بلا بنود.',
                ]);
            }

            $books = Book::query()
                ->whereIn('id', $items->pluck('book_id')->unique())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                if (! $books->get($item->book_id)?->is_active) {
                    throw ValidationException::withMessages([
                        'order' => 'لا يمكن اعتماد الطلب لأنه يحتوي على كتاب متوقف.',
                    ]);
                }
            }

            $order->update([
                'status' => PurchaseOrder::STATUS_APPROVED,
                'approved_at' => now(),
                'approved_by' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', "تم اعتماد الطلب {$purchaseOrder->order_number}.");
    }

    public function cancel(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:1000'],
        ], [
            'cancellation_reason.required' => 'اكتب سبب إلغاء المسودة.',
            'cancellation_reason.max' => 'يجب ألا يتجاوز سبب الإلغاء 1000 حرف.',
        ]);

        DB::transaction(function () use ($purchaseOrder, $request, $validated): void {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->id);

            if ($order->status !== PurchaseOrder::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'order' => 'يمكن إلغاء المسودة فقط قبل اعتمادها.',
                ]);
            }

            $order->update([
                'status' => PurchaseOrder::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $request->user()?->id,
                'cancellation_reason' => trim($validated['cancellation_reason']),
            ]);
        });

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', "تم إلغاء المسودة {$purchaseOrder->order_number} مع الاحتفاظ بسجلها.");
    }

    private function jodToFils(string $amount): int
    {
        [$dinars, $fils] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $dinars * 1000)
            + (int) str_pad($fils, 3, '0');
    }
}
