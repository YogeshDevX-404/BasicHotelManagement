<?php

namespace App\Http\Controllers;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\ActivityLogger;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(protected InventoryService $inventoryService) {}

    public function index(Request $request): View
    {
        $query = InventoryItem::with('category')->orderBy('name');

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->whereLike('name', $term)->orWhereLike('sku', $term));
        }

        if ($request->filled('category_id')) {
            $query->where('inventory_category_id', $request->integer('category_id'));
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('current_stock', '<=', 'minimum_stock_level');
        }

        $items = $query->paginate(15)->withQueryString();
        $categories = InventoryCategory::withCount('items')->orderBy('name')->get();
        $lowStockItems = InventoryItem::whereColumn('current_stock', '<=', 'minimum_stock_level')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inventory.index', compact('items', 'categories', 'lowStockItems'));
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_category_id' => ['required', 'integer', 'exists:inventory_categories,id'],
            'name' => ['required', 'string', 'max:160'],
            'sku' => ['required', 'string', 'max:60', 'unique:inventory_items,sku'],
            'unit' => ['required', 'string', 'max:30'],
            'current_stock' => ['required', 'numeric', 'min:0'],
            'minimum_stock_level' => ['required', 'numeric', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $data['is_active'] = true;
        $item = InventoryItem::create($data);
        if ((float) $item->current_stock > 0) {
            StockMovement::create([
                'inventory_item_id' => $item->id,
                'user_id' => Auth::id(),
                'movement_type' => 'adjustment_in',
                'quantity' => $item->current_stock,
                'balance_after' => $item->current_stock,
                'notes' => 'Opening stock',
            ]);
        }

        ActivityLogger::log('inventory.item_created', "Created inventory item {$item->name}", $item);

        return back()->with('success', "Item {$item->name} added.");
    }

    public function updateItem(Request $request, InventoryItem $item): RedirectResponse
    {
        $data = $request->validate([
            'inventory_category_id' => ['required', 'integer', 'exists:inventory_categories,id'],
            'name' => ['required', 'string', 'max:160'],
            'sku' => ['required', 'string', 'max:60', Rule::unique('inventory_items', 'sku')->ignore($item->id)],
            'unit' => ['required', 'string', 'max:30'],
            'minimum_stock_level' => ['required', 'numeric', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);

        $item->update($data);
        ActivityLogger::log('inventory.item_updated', "Updated inventory item {$item->name}", $item);

        return back()->with('success', "Item {$item->name} updated.");
    }

    public function destroyItem(InventoryItem $item): RedirectResponse
    {
        $name = $item->name;
        $item->delete();
        ActivityLogger::log('inventory.item_deleted', "Archived inventory item {$name}");

        return back()->with('success', "Item {$name} archived.");
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $data['slug'] = Str::slug($data['name']).'-'.Str::random(4);
        $cat = InventoryCategory::create($data);
        ActivityLogger::log('inventory.category_created', "Created inventory category {$cat->name}", $cat);

        return back()->with('success', 'Inventory category added.');
    }

    public function updateCategory(Request $request, InventoryCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $category->update($data);

        return back()->with('success', "Category {$category->name} updated.");
    }

    public function destroyCategory(InventoryCategory $category): RedirectResponse
    {
        if ($category->items()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete category with existing inventory items.']);
        }
        $category->delete();

        return back()->with('success', 'Inventory category deleted.');
    }

    public function adjustStock(Request $request, InventoryItem $item): RedirectResponse
    {
        $data = $request->validate([
            'movement_type' => ['required', 'in:consumption,adjustment_in,adjustment_out'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['required', 'string', 'max:500'],
        ]);

        $this->inventoryService->adjustStock($item, $data['movement_type'], (float) $data['quantity'], $data['notes'], Auth::user());

        return back()->with('success', "Stock updated for {$item->name}.");
    }

    public function purchases(): View
    {
        $purchases = Purchase::with(['supplier', 'creator', 'items.item'])->latest()->paginate(15);
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $items = InventoryItem::where('is_active', true)->orderBy('name')->get();

        return view('inventory.purchases', compact('purchases', 'suppliers', 'items'));
    }

    public function storePurchase(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $purchase = $this->inventoryService->recordPurchase($data, Auth::user());
        ActivityLogger::log('inventory.purchase', "Recorded purchase {$purchase->purchase_number}", $purchase);

        return back()->with('success', "Purchase {$purchase->purchase_number} recorded and stock updated.");
    }

    public function suppliers(): View
    {
        $suppliers = Supplier::withCount('purchases')->orderBy('name')->paginate(15);

        return view('inventory.suppliers', compact('suppliers'));
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:500'],
            'gstin' => ['nullable', 'string', 'max:30'],
        ]);
        $data['is_active'] = true;
        Supplier::create($data);

        return back()->with('success', 'Supplier added.');
    }

    public function updateSupplier(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:500'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $supplier->update($data);

        return back()->with('success', "Supplier {$supplier->name} updated.");
    }

    public function destroySupplier(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete supplier with recorded purchases.']);
        }
        $supplier->delete();

        return back()->with('success', 'Supplier deleted.');
    }

    public function movements(Request $request): View
    {
        $query = StockMovement::with(['item', 'user'])->latest();
        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->string('movement_type'));
        }
        $movements = $query->paginate(25)->withQueryString();

        return view('inventory.movements', compact('movements'));
    }
}
