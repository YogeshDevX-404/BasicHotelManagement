<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function recordPurchase(array $data, User $actor): Purchase
    {
        return DB::transaction(function () use ($data, $actor) {
            $purchase = Purchase::create([
                'purchase_number' => 'TMP-'.Str::uuid(),
                'supplier_id' => $data['supplier_id'],
                'created_by' => $actor->id,
                'purchase_date' => $data['purchase_date'],
                'total_amount' => 0.00,
                'status' => 'received',
                'notes' => $data['notes'] ?? null,
            ]);
            $purchaseNumber = 'PO-'.now()->format('Ymd').'-'.str_pad((string) $purchase->id, 4, '0', STR_PAD_LEFT);
            $purchase->update(['purchase_number' => $purchaseNumber]);

            $totalAmount = 0.00;
            foreach ($data['items'] as $row) {
                $item = InventoryItem::where('id', $row['inventory_item_id'])->lockForUpdate()->firstOrFail();
                $qty = round((float) $row['quantity'], 2);
                $cost = round((float) $row['unit_cost'], 2);
                $lineTotal = round($qty * $cost, 2);
                $totalAmount += $lineTotal;

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'inventory_item_id' => $item->id,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'line_total' => $lineTotal,
                ]);

                $newStock = round((float) $item->current_stock + $qty, 2);
                $item->update([
                    'current_stock' => $newStock,
                    'unit_cost' => $cost,
                ]);

                StockMovement::create([
                    'inventory_item_id' => $item->id,
                    'user_id' => $actor->id,
                    'movement_type' => 'purchase',
                    'quantity' => $qty,
                    'balance_after' => $newStock,
                    'reference_type' => Purchase::class,
                    'reference_id' => $purchase->id,
                    'notes' => "Purchase {$purchaseNumber}",
                ]);
            }

            $purchase->update(['total_amount' => round($totalAmount, 2)]);

            return $purchase->fresh(['supplier', 'items.item']);
        });
    }

    public function adjustStock(InventoryItem $item, string $type, float $quantity, string $notes, User $actor): StockMovement
    {
        return DB::transaction(function () use ($item, $type, $quantity, $notes, $actor) {
            $item = InventoryItem::where('id', $item->id)->lockForUpdate()->firstOrFail();
            $qty = round($quantity, 2);

            if ($qty <= 0) {
                throw ValidationException::withMessages(['quantity' => 'Quantity must be positive.']);
            }

            $isAddition = $type === 'adjustment_in';
            $newStock = $isAddition
                ? round((float) $item->current_stock + $qty, 2)
                : round((float) $item->current_stock - $qty, 2);

            if ($newStock < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Insufficient stock. Available: '.number_format((float) $item->current_stock, 2),
                ]);
            }

            $item->update(['current_stock' => $newStock]);

            return StockMovement::create([
                'inventory_item_id' => $item->id,
                'user_id' => $actor->id,
                'movement_type' => $type,
                'quantity' => $qty,
                'balance_after' => $newStock,
                'notes' => $notes,
            ]);
        });
    }
}
