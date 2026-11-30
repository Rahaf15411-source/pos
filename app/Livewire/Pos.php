<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Pos extends Component
{
    public string $search = '';
    public array $cart = []; // [product_id => qty]
    public string $discountType = 'fixed';
    public $discountValue = 0;
    public string $paymentMethod = 'cash';
    public ?string $customerName = null;
    public ?string $lastOrder = null;

    #[Computed]
    public function products()
    {
        return Product::active()->search($this->search)->orderBy('name')->limit(60)->get();
    }

    #[Computed]
    public function items()
    {
        $products = Product::whereIn('id', array_keys($this->cart))->get()->keyBy('id');

        return collect($this->cart)->map(function ($qty, $id) use ($products) {
            $p = $products->get($id);

            return $p ? [
                'product' => $p,
                'qty' => $qty,
                'total' => (float) $p->price * $qty,
            ] : null;
        })->filter();
    }

    #[Computed]
    public function subtotal(): float
    {
        return (float) $this->items->sum('total');
    }

    #[Computed]
    public function discountAmount(): float
    {
        $value = max((float) $this->discountValue, 0);

        return $this->discountType === 'percent'
            ? round($this->subtotal * min($value, 100) / 100, 2)
            : min($value, $this->subtotal);
    }

    #[Computed]
    public function total(): float
    {
        return round($this->subtotal - $this->discountAmount, 2);
    }

    public function addToCart(int $id): void
    {
        $this->resetErrorBag();
        $product = Product::active()->findOrFail($id);
        $qty = ($this->cart[$id] ?? 0) + 1;

        if ($qty > $product->stock_quantity) {
            $this->addError('cart', "Only {$product->stock_quantity} left of {$product->name}.");
            return;
        }

        $this->cart[$id] = $qty;
        $this->lastOrder = null;
    }

    public function scan(): void
    {
        $products = $this->products;

        if ($products->count() === 1 && $products->first()->stock_quantity > 0) {
            $this->addToCart($products->first()->id);
            $this->search = '';
        }
    }

    public function increment(int $id): void
    {
        $this->addToCart($id);
    }

    public function decrement(int $id): void
    {
        $this->resetErrorBag();

        if (($this->cart[$id] ?? 0) <= 1) {
            unset($this->cart[$id]);
            return;
        }

        $this->cart[$id]--;
    }

    public function remove(int $id): void
    {
        unset($this->cart[$id]);
    }

    public function clearCart(): void
    {
        $this->reset('cart', 'discountValue', 'customerName');
        $this->resetErrorBag();
    }

    public function checkout(OrderService $service): void
    {
        $this->validate([
            'cart' => 'required|array|min:1',
            'discountType' => 'in:fixed,percent',
            'discountValue' => 'nullable|numeric|min:0',
            'paymentMethod' => 'required|in:cash,card,transfer',
            'customerName' => 'nullable|string|max:255',
        ], ['cart.required' => 'The cart is empty.', 'cart.min' => 'The cart is empty.']);

        try {
            $order = $service->createOrder($this->cart, [
                'discount_type' => $this->discountType,
                'discount_value' => $this->discountValue ?: 0,
                'payment_method' => $this->paymentMethod,
                'customer_name' => $this->customerName,
            ]);
        } catch (ValidationException $e) {
            $this->addError('cart', collect($e->errors())->flatten()->first());
            return;
        }

        $this->lastOrder = $order->order_number;
        $this->clearCart();
    }

    public function render()
    {
        return view('livewire.pos')->layout('components.layouts.app');
    }
}
