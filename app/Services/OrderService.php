<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * إنشاء طلب من السلة (checkout).
     *
     * @param array $cart  [product_id => qty]
     * @param array $data  discount_type, discount_value, payment_method, customer_name
     */
    public function createOrder(array $cart, array $data = []): Order
    {
        return DB::transaction(function () use ($cart, $data) {
            ksort($cart); // ترتيب ثابت يمنع deadlock

            // قفل المنتجات أثناء العملية
            $products = Product::whereIn('id', array_keys($cart))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $lines = [];

            foreach ($cart as $id => $qty) {
                $product = $products->get($id);

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => 'One of the products is no longer available.',
                    ]);
                }

                if ($product->stock_quantity < $qty) {
                    throw ValidationException::withMessages([
                        'cart' => "Not enough stock for {$product->name} (available: {$product->stock_quantity}).",
                    ]);
                }

                $lineTotal = round((float) $product->price * $qty, 2);
                $subtotal += $lineTotal;
                $lines[] = compact('product', 'qty', 'lineTotal');
            }

            // الخصم
            $discountType = $data['discount_type'] ?? null;
            $discountValue = max((float) ($data['discount_value'] ?? 0), 0);

            $discountAmount = match ($discountType) {
                'percent' => round($subtotal * min($discountValue, 100) / 100, 2),
                'fixed' => min($discountValue, $subtotal),
                default => 0,
            };

            $total = round($subtotal - $discountAmount, 2);

            // الطلب
            $order = Order::create([
                'user_id' => auth()->id(),
                'customer_name' => $data['customer_name'] ?? null,
                'subtotal' => $subtotal,
                'discount_type' => $discountValue > 0 ? $discountType : null,
                'discount_value' => $discountValue,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'payment_method' => $data['payment_method'] ?? 'cash',
                'payment_status' => 'paid',
                'amount_paid' => $total,
                'status' => 'pending',
            ]);

            // العناصر + خصم المخزون + حركة المخزون
            foreach ($lines as $line) {
                $product = $line['product'];
                $before = $product->stock_quantity;

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'unit_price' => $product->price,
                    'quantity' => $line['qty'],
                    'subtotal' => $line['lineTotal'],
                ]);

                $product->decrement('stock_quantity', $line['qty']);

                StockMovement::create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'user_id' => auth()->id(),
                    'type' => 'sale',
                    'quantity' => -$line['qty'],
                    'quantity_before' => $before,
                    'quantity_after' => $before - $line['qty'],
                ]);
            }

            // أول سجل في التتبّع
            $order->statusHistories()->create([
                'from_status' => null,
                'to_status' => 'pending',
                'changed_by' => auth()->id(),
                'note' => 'Order created from POS',
            ]);

            return $order;
        });
    }

    /**
     * تغيير حالة الطلب مع التتبّع.
     */
    public function changeStatus(Order $order, string $to, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $to, $note) {
            // قفل الطلب يمنع عمليتين متزامنتين عليه
            $order = Order::with('items')->lockForUpdate()->findOrFail($order->id);
            $from = $order->status;

            if ($from === $to) {
                return $order;
            }

            if ($from === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => 'Cannot change the status of a cancelled order.',
                ]);
            }

            $data = ['status' => $to];

            if ($to === 'completed') {
                $data['completed_at'] = now();
            }

            if ($to === 'cancelled') {
                $this->restoreStock($order);

                $data['stock_restored'] = true;
                $data['cancelled_at'] = now();

                if ($order->payment_status === 'paid') {
                    $data['payment_status'] = 'refunded';
                }
            }

            $order->update($data);

            $order->statusHistories()->create([
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => auth()->id(),
                'note' => $note,
            ]);

            return $order;
        });
    }

    /**
     * إلغاء الطلب (يسترجع المخزون مرة واحدة فقط).
     */
    public function cancel(Order $order, ?string $note = null): Order
    {
        return $this->changeStatus($order, 'cancelled', $note);
    }

    /**
     * تغيير حالة الدفع.
     */
    public function updatePaymentStatus(Order $order, string $status): Order
    {
        $order->update([
            'payment_status' => $status,
            'amount_paid' => $status === 'paid' ? $order->total : $order->amount_paid,
        ]);

        return $order;
    }

    /**
     * استرجاع المخزون (محمي من التكرار).
     */
    private function restoreStock(Order $order): void
    {
        if ($order->stock_restored) {
            return; // تم الاسترجاع مسبقاً
        }

        foreach ($order->items->sortBy('product_id') as $item) {
            $product = Product::withTrashed()->lockForUpdate()->find($item->product_id);

            $before = $product->stock_quantity;
            $product->increment('stock_quantity', $item->quantity);

            StockMovement::create([
                'product_id' => $product->id,
                'order_id' => $order->id,
                'user_id' => auth()->id(),
                'type' => 'restore',
                'quantity' => $item->quantity,
                'quantity_before' => $before,
                'quantity_after' => $before + $item->quantity,
                'note' => "Order {$order->order_number} cancelled",
            ]);
        }
    }
}
