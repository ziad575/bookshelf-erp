<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\InventoryMovement;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesReturnController extends Controller
{
    public function create(Sale $sale): View
    {
        $this->ensureSaleIsInUserBranch($sale);

        abort_unless($sale->status === 'completed', 404);

        $sale->load(['branch', 'items.book', 'items.returns']);

        return view('sales-returns.create', compact('sale'));
    }

    public function store(Request $request, Sale $sale): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sale_item_id' => [
                'required',
                'integer',
                'distinct',
                'exists:sale_items,id',
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $salesReturn = DB::transaction(function () use ($validated, $sale) {
            $lockedSale = Sale::whereKey($sale->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSaleIsInUserBranch($lockedSale);

            if ($lockedSale->status !== 'completed') {
                throw ValidationException::withMessages([
                    'sale' => 'لا يمكن إرجاع بنود عملية بيع غير مكتملة.',
                ]);
            }

            $branch = Branch::query()
                ->lockForUpdate()
                ->findOrFail($lockedSale->branch_id);

            if (! $branch->is_active) {
                throw ValidationException::withMessages([
                    'sale' => 'لا يمكن تسجيل المرتجع لأن فرع عملية البيع متوقف.',
                ]);
            }

            $requestedItems = collect($validated['items']);
            $saleItemIds = $requestedItems
                ->pluck('sale_item_id')
                ->map(fn ($id) => (int) $id);

            $saleItems = SaleItem::where('sale_id', $lockedSale->id)
                ->whereIn('id', $saleItemIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($saleItems->count() !== $saleItemIds->count()) {
                throw ValidationException::withMessages([
                    'items' => 'تحتوي القائمة على بند لا يتبع فاتورة البيع هذه.',
                ]);
            }

            $returnLines = [];
            $refundTotalFils = 0;

            foreach ($requestedItems as $requestedItem) {
                $saleItem = $saleItems[(int) $requestedItem['sale_item_id']];
                $requestedQuantity = (int) $requestedItem['quantity'];

                $alreadyReturned = SalesReturnItem::where('sale_item_id', $saleItem->id)
                    ->sum('quantity');

                $remainingQuantity = $saleItem->quantity - $alreadyReturned;

                if ($requestedQuantity > $remainingQuantity) {
                    $bookTitle = $saleItem->book()->value('title');

                    throw ValidationException::withMessages([
                        'items' => "الكمية المرتجعة من «{$bookTitle}» تتجاوز المتبقي، وهو {$remainingQuantity} نسخة.",
                    ]);
                }

                $unitRefundFils = $lockedSale->subtotal_fils > 0
                    ? intdiv(
                        $saleItem->unit_price_fils * $lockedSale->total_fils,
                        $lockedSale->subtotal_fils
                    )
                    : 0;

                $lineRefundFils = $unitRefundFils * $requestedQuantity;
                $refundTotalFils += $lineRefundFils;

                $returnLines[] = [
                    'sale_item' => $saleItem,
                    'quantity' => $requestedQuantity,
                    'unit_refund_fils' => $unitRefundFils,
                    'line_refund_fils' => $lineRefundFils,
                ];
            }

            $salesReturn = SalesReturn::create([
                'return_number' => 'RET-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6)),
                'sale_id' => $lockedSale->id,
                'branch_id' => $lockedSale->branch_id,
                'created_by' => auth()->id(),
                'returned_at' => now(),
                'refund_total_fils' => $refundTotalFils,
                'reason' => $validated['reason'] ?? null,
            ]);

            foreach ($returnLines as $line) {
                $saleItem = $line['sale_item'];

                SalesReturnItem::create([
                    'sales_return_id' => $salesReturn->id,
                    'sale_item_id' => $saleItem->id,
                    'quantity' => $line['quantity'],
                    'unit_refund_fils' => $line['unit_refund_fils'],
                    'line_refund_fils' => $line['line_refund_fils'],
                ]);

                InventoryMovement::create([
                    'branch_id' => $lockedSale->branch_id,
                    'book_id' => $saleItem->book_id,
                    'movement_type' => InventoryMovement::TYPE_RETURN,
                    'quantity_change' => $line['quantity'],
                    'reference_type' => SalesReturn::class,
                    'reference_id' => $salesReturn->id,
                    'created_by' => auth()->id(),
                    'note' => 'مرتجع رقم ' . $salesReturn->return_number,
                ]);
            }

            return $salesReturn;
        });

        return redirect()
            ->route('sales.show', $sale)
            ->with(
                'success',
                'تم تسجيل المرتجع وإعادة الكمية إلى المخزون. رقم المرتجع: ' . $salesReturn->return_number
            );
    }

    private function ensureSaleIsInUserBranch(Sale $sale): void
    {
        $user = auth()->user();

        if (
            $user->role === 'staff'
            && (!$user->branch_id || (int) $sale->branch_id !== (int) $user->branch_id)
        ) {
            abort(403, 'لا يمكنك الوصول إلى مبيعات فرع آخر.');
        }
    }
}
