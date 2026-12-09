<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Branch;
use App\Models\InventoryMovement;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(): View
    {
        $salesQuery = Sale::with('branch');

        if (auth()->user()->role === 'staff') {
            $salesQuery->where('branch_id', auth()->user()->branch_id ?? 0);
        }

        $sales = $salesQuery
            ->latest('sold_at')
            ->paginate(15);

        return view('sales.index', compact('sales'));
    }

    public function create(): View
    {
        if (auth()->user()->role === 'staff') {
            $branch = Branch::query()
                ->where('is_active', true)
                ->find(auth()->user()->branch_id);

            if (! $branch) {
                abort(403, 'حسابك غير مرتبط بفرع نشط.');
            }

            $branches = collect([$branch]);
        } else {
            $branches = Branch::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        $books = Book::where('is_active', true)
            ->orderBy('title')
            ->get();

        $stockByBranch = InventoryMovement::query()
            ->whereIn('branch_id', $branches->pluck('id'))
            ->selectRaw('branch_id, book_id, COALESCE(SUM(quantity_change), 0) as quantity')
            ->groupBy('branch_id', 'book_id')
            ->get()
            ->groupBy('branch_id')
            ->map(fn ($movements) => $movements->mapWithKeys(
                fn (InventoryMovement $movement) => [
                    (string) $movement->book_id => (int) $movement->quantity,
                ]
            )->all())
            ->all();

        return view('sales.create', compact('branches', 'books', 'stockByBranch'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'payment_method' => ['required', 'in:cash,card,transfer'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.book_id' => ['required', 'integer', 'exists:books,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();

        if ($user->role === 'staff') {
            if (! $user->branch_id) {
                abort(403, 'حسابك غير مرتبط بفرع.');
            }

            if ((int) $validated['branch_id'] !== (int) $user->branch_id) {
                abort(403, 'لا يمكنك تسجيل بيع لفرع آخر.');
            }

            $branchId = (int) $user->branch_id;
        } else {
            $branchId = (int) $validated['branch_id'];
        }

        $sale = DB::transaction(function () use ($validated, $branchId) {
            $requestedItems = collect($validated['items']);

            $quantitiesByBook = $requestedItems
                ->groupBy(fn ($item) => (int) $item['book_id'])
                ->map(fn ($items) => $items->sum(fn ($item) => (int) $item['quantity']));

            $books = Book::whereIn('id', $quantitiesByBook->keys())
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            if ($books->count() !== $quantitiesByBook->count()) {
                throw ValidationException::withMessages([
                    'items' => 'تحتوي القائمة على كتاب غير نشط أو غير موجود.',
                ]);
            }

            foreach ($quantitiesByBook as $bookId => $requestedQuantity) {
                $currentBalance = InventoryMovement::where('branch_id', $branchId)
                    ->where('book_id', $bookId)
                    ->lockForUpdate()
                    ->sum('quantity_change');

                if ($currentBalance < $requestedQuantity) {
                    $bookTitle = $books[$bookId]->title;

                    throw ValidationException::withMessages([
                        'items' => "الرصيد غير كافٍ للكتاب: {$bookTitle}. المتاح {$currentBalance} نسخة.",
                    ]);
                }
            }

            $subtotalFils = 0;

            foreach ($requestedItems as $item) {
                $book = $books[(int) $item['book_id']];
                $subtotalFils += $book->selling_price_fils * (int) $item['quantity'];
            }

            $discountFils = (int) round(((float) ($validated['discount'] ?? 0)) * 1000);

            if ($discountFils > $subtotalFils) {
                throw ValidationException::withMessages([
                    'discount' => 'لا يمكن أن يتجاوز الخصم قيمة البيع.',
                ]);
            }

            $sale = Sale::create([
                'sale_number' => 'SALE-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'branch_id' => $branchId,
                'created_by' => auth()->id(),
                'sold_at' => now(),
                'status' => 'completed',
                'payment_method' => $validated['payment_method'],
                'subtotal_fils' => $subtotalFils,
                'discount_fils' => $discountFils,
                'total_fils' => $subtotalFils - $discountFils,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($requestedItems as $item) {
                $book = $books[(int) $item['book_id']];
                $quantity = (int) $item['quantity'];
                $lineTotalFils = $book->selling_price_fils * $quantity;

                $sale->items()->create([
                    'book_id' => $book->id,
                    'quantity' => $quantity,
                    'unit_price_fils' => $book->selling_price_fils,
                    'line_total_fils' => $lineTotalFils,
                ]);

                InventoryMovement::create([
                    'branch_id' => $branchId,
                    'book_id' => $book->id,
                    'movement_type' => InventoryMovement::TYPE_SALE,
                    'quantity_change' => -$quantity,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'created_by' => auth()->id(),
                    'note' => 'بيع رقم '.$sale->sale_number,
                ]);
            }

            return $sale;
        });

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'تم تسجيل البيع وخصم الكميات من المخزون.');
    }

    public function show(Sale $sale): View
    {
        if (
            auth()->user()->role === 'staff'
            && (int) $sale->branch_id !== (int) auth()->user()->branch_id
        ) {
            abort(403, 'لا يمكنك عرض فاتورة فرع آخر.');
        }

        $sale->load([
            'branch',
            'creator',
            'items.book',
            'returns.items.saleItem.book',
        ]);

        return view('sales.show', compact('sale'));
    }
}
