<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Branch;
use App\Models\InventoryMovement;
use App\Models\PurchaseOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseOrderReceivingController extends Controller
{
    public function export(PurchaseOrder $purchaseOrder): StreamedResponse
    {
        $receipts = InventoryMovement::query()
            ->with(['book', 'createdBy'])
            ->where('movement_type', InventoryMovement::TYPE_RECEIPT)
            ->where('reference_type', 'purchase_order')
            ->where('reference_id', $purchaseOrder->id)
            ->oldest()
            ->get();

        return response()->streamDownload(function () use ($receipts): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('تعذر إنشاء ملف التصدير.');
            }

            $safeText = static function ($value): string {
                $text = (string) ($value ?? '');

                if (preg_match('/^\s*[=+\-@]/u', $text) === 1
                    || preg_match('/^0\d+$/', $text) === 1) {
                    return "'".$text;
                }

                return $text;
            };

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, [
                    'التاريخ والوقت',
                    'الكتاب',
                    'ISBN',
                    'الكمية المستلمة',
                    'المستخدم',
                    'الملاحظة',
                ], ',', '"', '');

                foreach ($receipts as $receipt) {
                    fputcsv($output, [
                        $receipt->created_at?->format('Y-m-d H:i') ?? '',
                        $safeText($receipt->book->title),
                        $safeText($receipt->book->isbn),
                        (int) $receipt->quantity_change,
                        $safeText($receipt->createdBy?->name ?? 'غير مسجل'),
                        $safeText($receipt->note),
                    ], ',', '"', '');
                }
            } finally {
                fclose($output);
            }
        }, 'receipts-'.$purchaseOrder->order_number.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load([
            'supplier',
            'branch',
            'items.book',
        ]);

        $receipts = InventoryMovement::query()
            ->with(['book', 'createdBy'])
            ->where('movement_type', InventoryMovement::TYPE_RECEIPT)
            ->where('reference_type', 'purchase_order')
            ->where('reference_id', $purchaseOrder->id)
            ->latest()
            ->get();

        return view('purchase-orders.receiving', [
            'purchaseOrder' => $purchaseOrder,
            'receipts' => $receipts,
        ]);
    }

    public function receive(
        Request $request,
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        $purchaseOrder->load('items');

        if ($purchaseOrder->items->isEmpty()) {
            throw ValidationException::withMessages([
                'received_quantities' => 'لا يحتوي الطلب على بنود للاستلام.',
            ]);
        }

        $allowedItemIds = $purchaseOrder->items
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->implode(',');

        $rules = [
            'received_quantities' => [
                'required',
                'array:' . $allowedItemIds,
            ],
            'receipt_note' => [
                'required',
                'string',
                'max:1000',
            ],
        ];

        $messages = [
            'receipt_note.required' => 'اكتب ملاحظة عن عملية الاستلام.',
        ];

        foreach ($purchaseOrder->items as $item) {
            $remaining = max(
                0,
                (int) $item->quantity_ordered - (int) $item->quantity_received
            );

            $rules['received_quantities.' . $item->id] = [
                'required',
                'integer',
                'min:0',
                'max:' . $remaining,
            ];

            $messages['received_quantities.' . $item->id . '.max'] =
                "الكمية المستلمة تتجاوز المتبقي للكتاب {$item->book_id}.";
        }

        $validated = $request->validate($rules, $messages);

        $fullyReceived = DB::transaction(function () use (
            $validated,
            $purchaseOrder,
            $request
        ): bool {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->id);

            if ($order->status !== PurchaseOrder::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'order' => 'يمكن استلام الطلب المعتمد فقط.',
                ]);
            }

            $branch = Branch::query()
                ->lockForUpdate()
                ->findOrFail($order->branch_id);

            if (! $branch->is_active) {
                throw ValidationException::withMessages([
                    'order' => 'لا يمكن استلام التوريد لأن الفرع متوقف.',
                ]);
            }

            $items = $order->items()
                ->lockForUpdate()
                ->get();

            $books = Book::query()
                ->whereIn('id', $items->pluck('book_id')->unique())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                if (! $books->get($item->book_id)?->is_active) {
                    throw ValidationException::withMessages([
                        'received_quantities.' . $item->id =>
                            'لا يمكن استلام كتاب متوقف عن التداول.',
                    ]);
                }
            }

            $totalReceivedNow = 0;

            foreach ($items as $item) {
                $quantity = (int) $validated['received_quantities'][$item->id];
                $remaining = (int) $item->quantity_ordered
                    - (int) $item->quantity_received;

                if ($quantity > $remaining) {
                    throw ValidationException::withMessages([
                        'received_quantities.' . $item->id =>
                            "المتبقي من هذا الكتاب هو {$remaining} فقط.",
                    ]);
                }

                $totalReceivedNow += $quantity;
            }

            if ($totalReceivedNow < 1) {
                throw ValidationException::withMessages([
                    'received_quantities' => 'أدخل كمية واحدة على الأقل للاستلام.',
                ]);
            }

            foreach ($items as $item) {
                $quantity = (int) $validated['received_quantities'][$item->id];

                if ($quantity === 0) {
                    continue;
                }

                $item->quantity_received =
                    (int) $item->quantity_received + $quantity;
                $item->save();

                InventoryMovement::create([
                    'branch_id' => $order->branch_id,
                    'book_id' => $item->book_id,
                    'movement_type' => InventoryMovement::TYPE_RECEIPT,
                    'quantity_change' => $quantity,
                    'reference_type' => 'purchase_order',
                    'reference_id' => $order->id,
                    'created_by' => $request->user()?->id,
                    'note' => $validated['receipt_note'],
                ]);
            }

            $allItemsReceived = ! $order->items()
                ->whereColumn('quantity_received', '<', 'quantity_ordered')
                ->exists();

            if ($allItemsReceived) {
                $order->update([
                    'status' => PurchaseOrder::STATUS_RECEIVED,
                    'received_at' => now(),
                ]);
            }

            return $allItemsReceived;
        });

        $message = $fullyReceived
            ? "اكتمل استلام الطلب {$purchaseOrder->order_number}."
            : "سُجل الاستلام الجزئي للطلب {$purchaseOrder->order_number}.";

        return redirect()
            ->route('purchase-orders.receiving.show', $purchaseOrder)
            ->with('success', $message);
    }

    public function close(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        DB::transaction(function () use ($purchaseOrder): void {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->id);

            if ($order->status !== PurchaseOrder::STATUS_RECEIVED) {
                throw ValidationException::withMessages([
                    'order' => 'يمكن إغلاق الطلب بعد اكتمال استلامه فقط.',
                ]);
            }

            $hasUnreceivedItems = $order->items()
                ->whereColumn('quantity_received', '<', 'quantity_ordered')
                ->exists();

            if ($hasUnreceivedItems) {
                throw ValidationException::withMessages([
                    'order' => 'لا يمكن إغلاق طلب ما زالت له كميات غير مستلمة.',
                ]);
            }

            $order->update([
                'status' => PurchaseOrder::STATUS_CLOSED,
                'closed_at' => now(),
            ]);
        });

        return redirect()
            ->route('purchase-orders.receiving.show', $purchaseOrder)
            ->with('success', "تم إغلاق الطلب {$purchaseOrder->order_number}.");
    }
}
