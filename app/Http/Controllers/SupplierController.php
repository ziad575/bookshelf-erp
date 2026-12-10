<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $search = $filters['search'];

        $suppliers = $this->filteredSuppliers($filters)
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
            'filters' => $filters,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $suppliers = $this->filteredSuppliers($filters)->orderBy('name')->lazy(300);

        return response()->streamDownload(function () use ($suppliers): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new \RuntimeException('تعذر إنشاء ملف التصدير.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, [
                    'المورد',
                    'الشخص المسؤول',
                    'الهاتف',
                    'البريد الإلكتروني',
                    'العنوان',
                    'الحالة',
                ], ',', '"', '');

                foreach ($suppliers as $supplier) {
                    fputcsv($output, [
                        $this->safeCsvText($supplier->name),
                        $this->safeCsvText($supplier->contact_name),
                        $this->safeCsvText($supplier->phone),
                        $this->safeCsvText($supplier->email),
                        $this->safeCsvText($supplier->address),
                        $supplier->is_active ? 'نشط' : 'متوقف',
                    ], ',', '"', '');
                }
            } finally {
                fclose($output);
            }
        }, 'suppliers-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        return [
            'search' => trim($validated['search'] ?? ''),
            'status' => $validated['status'] ?? '',
        ];
    }

    private function filteredSuppliers(array $filters): Builder
    {
        $search = $filters['search'];

        return Supplier::query()
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $supplierQuery) use ($search) {
                    $supplierQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('contact_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(
                $filters['status'] !== '',
                fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active')
            );
    }

    private function safeCsvText(?string $value): string
    {
        $value ??= '';

        if (preg_match('/^\s*[=+\-@]/u', $value) === 1 || preg_match('/^0\d+$/', $value) === 1) {
            return "'".$value;
        }

        return $value;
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
            ->where('purchase_orders.status', '!=', PurchaseOrder::STATUS_CANCELLED)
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
        $isActive = DB::transaction(function () use ($supplier): bool {
            $lockedSupplier = Supplier::query()
                ->lockForUpdate()
                ->findOrFail($supplier->id);

            $lockedSupplier->update([
                'is_active' => ! $lockedSupplier->is_active,
            ]);

            return (bool) $lockedSupplier->is_active;
        });

        $message = $isActive
            ? 'تم تفعيل المورد.'
            : 'تم إيقاف المورد.';

        return redirect()
            ->route('suppliers.index')
            ->with('success', $message);
    }
}
