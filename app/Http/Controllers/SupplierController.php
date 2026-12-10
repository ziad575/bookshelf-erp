<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim($validated['search'] ?? '');

        $suppliers = Supplier::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($supplierQuery) use ($search) {
                    $supplierQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('contact_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'contact_name' => ['nullable', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:255'],
                'address' => ['nullable', 'string', 'max:2000'],
            ],
            [
                'name.required' => 'اكتب اسم المورد.',
                'email.email' => 'أدخل بريدًا إلكترونيًا صالحًا.',
            ]
        );

        Supplier::create([
            ...$validated,
            'is_active' => true,
        ]);

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'تمت إضافة المورد بنجاح.');
    }

    public function show(Supplier $supplier): View
    {
        $supplier->loadCount([
            'purchaseOrders',
            'purchaseOrders as draft_orders_count' => fn (Builder $query) => $query
                ->where('status', PurchaseOrder::STATUS_DRAFT),
            'purchaseOrders as approved_orders_count' => fn (Builder $query) => $query
                ->where('status', PurchaseOrder::STATUS_APPROVED),
            'purchaseOrders as received_orders_count' => fn (Builder $query) => $query
                ->where('status', PurchaseOrder::STATUS_RECEIVED),
            'purchaseOrders as closed_orders_count' => fn (Builder $query) => $query
                ->where('status', PurchaseOrder::STATUS_CLOSED),
            'purchaseOrders as cancelled_orders_count' => fn (Builder $query) => $query
                ->where('status', PurchaseOrder::STATUS_CANCELLED),
        ]);

        $purchaseOrders = $supplier->purchaseOrders()
            ->with(['branch', 'items.book'])
            ->withCount('items')
            ->latest('ordered_at')
            ->latest('id')
            ->paginate(10);

        $totalAmountFils = DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->where('purchase_orders.supplier_id', $supplier->id)
            ->sum(DB::raw('purchase_order_items.quantity_ordered * purchase_order_items.unit_cost_fils'));

        return view('suppliers.show', [
            'supplier' => $supplier,
            'purchaseOrders' => $purchaseOrders,
            'totalAmountFils' => (int) $totalAmountFils,
        ]);
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'contact_name' => ['nullable', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:255'],
                'address' => ['nullable', 'string', 'max:2000'],
            ],
            [
                'name.required' => 'اكتب اسم المورد.',
                'email.email' => 'أدخل بريدًا إلكترونيًا صالحًا.',
            ]
        );

        $supplier->update($validated);

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'تم تحديث بيانات المورد بنجاح.');
    }

    public function toggleStatus(Supplier $supplier): RedirectResponse
    {
        $supplier->update([
            'is_active' => ! $supplier->is_active,
        ]);

        $message = $supplier->is_active
            ? 'تم تفعيل المورد.'
            : 'تم إيقاف المورد.';

        return redirect()
            ->route('suppliers.index')
            ->with('success', $message);
    }
}
