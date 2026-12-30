<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\MenuItem;
use App\Models\MenuItemOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = $request->user()->cart()
            ->with(['restaurant', 'items.menuItem'])
            ->first();

        $subtotal = $cart?->items->sum(
            fn (CartItem $item): float => ((float) $item->menuItem->price
                + collect($item->options ?? [])
                    ->sum(fn (array $option): float => (float) $option['price_adjustment'])) * $item->quantity,
        ) ?? 0;

        return view('cart.index', [
            'cart' => $cart,
            'subtotal' => $subtotal,
        ]);
    }

    public function store(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'option_ids' => ['sometimes', 'array', 'max:20'],
            'option_ids.*' => ['integer', 'distinct'],
        ]);

        DB::transaction(function () use ($request, $menuItem, $validated): void {
            $user = $request->user();
            $user->newQuery()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $cart = $user->cart()->lockForUpdate()->first();
            $freshMenuItem = MenuItem::query()
                ->with('restaurant')
                ->lockForUpdate()
                ->findOrFail($menuItem->id);

            if (! $freshMenuItem->is_available || ! $freshMenuItem->restaurant->is_active) {
                throw ValidationException::withMessages([
                    'cart' => __('Menu ini sedang tidak tersedia.'),
                ]);
            }

            if ($freshMenuItem->stock !== null && $freshMenuItem->stock < $validated['quantity']) {
                throw ValidationException::withMessages([
                    'cart' => __('Stok menu tidak mencukupi untuk jumlah yang diminta.'),
                ]);
            }

            if (! $freshMenuItem->restaurant->is_open) {
                throw ValidationException::withMessages([
                    'cart' => __('Restoran sedang tutup dan belum menerima pesanan.'),
                ]);
            }

            if ($cart && $cart->restaurant_id !== $freshMenuItem->restaurant_id) {
                throw ValidationException::withMessages([
                    'cart' => __('Keranjangmu berisi menu dari restoran lain. Kosongkan keranjang sebelum memilih restoran baru.'),
                ]);
            }

            $cart ??= $user->cart()->create([
                'restaurant_id' => $freshMenuItem->restaurant_id,
            ]);

            $selectedOptions = $this->selectedOptions($freshMenuItem, $validated['option_ids'] ?? []);
            $optionSignature = hash('sha256', implode(',', collect($selectedOptions)->pluck('id')->sort()->all()));

            $cartItem = $cart->items()
                ->where('menu_item_id', $freshMenuItem->id)
                ->where('option_signature', $optionSignature)
                ->lockForUpdate()
                ->first();

            $quantity = ($cartItem?->quantity ?? 0) + $validated['quantity'];

            if ($quantity > 20) {
                throw ValidationException::withMessages([
                    'cart' => __('Jumlah maksimal untuk satu menu adalah 20.'),
                ]);
            }

            if ($freshMenuItem->stock !== null && $freshMenuItem->stock < $quantity) {
                throw ValidationException::withMessages([
                    'cart' => __('Stok menu tidak mencukupi untuk jumlah yang diminta.'),
                ]);
            }

            if ($cartItem) {
                $cartItem->update(['quantity' => $quantity]);
            } else {
                $cart->items()->create([
                    'menu_item_id' => $freshMenuItem->id,
                    'quantity' => $quantity,
                    'options' => $selectedOptions,
                    'option_signature' => $optionSignature,
                ]);
            }
        });

        return back()->with('status', __('Menu berhasil ditambahkan ke keranjang.'));
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $cart = $request->user()->cart()->first();

        abort_if(! $cart, 404);

        $ownedCartItem = $cart->items()
            ->with('menuItem.restaurant')
            ->whereKey($cartItem->id)
            ->firstOrFail();

        if (
            ! $ownedCartItem->menuItem->is_available
            || ! $ownedCartItem->menuItem->restaurant->is_active
            || ! $ownedCartItem->menuItem->restaurant->is_open
        ) {
            throw ValidationException::withMessages([
                'cart' => __('Menu ini tidak dapat diperbarui karena sedang tidak tersedia.'),
            ]);
        }

        if ($ownedCartItem->menuItem->stock !== null && $ownedCartItem->menuItem->stock < $validated['quantity']) {
            throw ValidationException::withMessages([
                'cart' => __('Stok menu tidak mencukupi untuk jumlah yang diminta.'),
            ]);
        }

        $ownedCartItem->update(['quantity' => $validated['quantity']]);

        return to_route('cart.index')->with('status', __('Jumlah menu berhasil diperbarui.'));
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $cart = $request->user()->cart()->first();

        abort_if(! $cart, 404);

        $ownedCartItem = $cart->items()->whereKey($cartItem->id)->firstOrFail();
        $ownedCartItem->delete();

        if (! $cart->items()->exists()) {
            $cart->delete();
        }

        return to_route('cart.index')->with('status', __('Menu dihapus dari keranjang.'));
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->user()->cart()->delete();

        return to_route('cart.index')->with('status', __('Keranjang berhasil dikosongkan.'));
    }

    /**
     * @param  array<int, int>  $optionIds
     * @return array<int, array{id:int,name:string,type:string,group_name:?string,price_adjustment:string}>
     */
    private function selectedOptions(MenuItem $menuItem, array $optionIds): array
    {
        if ($optionIds === []) {
            $requiredVariantGroups = $menuItem->options()
                ->where('type', 'variant')
                ->where('is_available', true)
                ->whereNotNull('group_name')
                ->distinct()
                ->pluck('group_name');
            if ($requiredVariantGroups->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'option_ids' => __('Pilih satu opsi untuk setiap varian menu.'),
                ]);
            }

            return [];
        }

        $options = MenuItemOption::query()
            ->where('menu_item_id', $menuItem->id)
            ->where('is_available', true)
            ->whereIn('id', $optionIds)
            ->get();

        if ($options->count() !== count(array_unique($optionIds))) {
            throw ValidationException::withMessages([
                'option_ids' => __('Pilihan menu tidak valid.'),
            ]);
        }

        $variantGroups = $options->where('type', 'variant')->groupBy('group_name');
        $allVariantGroups = $menuItem->options()
            ->where('type', 'variant')
            ->where('is_available', true)
            ->whereNotNull('group_name')
            ->distinct()
            ->pluck('group_name');
        if ($allVariantGroups->diff($variantGroups->keys())->isNotEmpty()
            || $variantGroups->contains(fn ($group) => $group->count() !== 1)) {
            throw ValidationException::withMessages([
                'option_ids' => __('Pilih satu opsi untuk setiap varian menu.'),
            ]);
        }

        return $options->sortBy('id')->map(fn (MenuItemOption $option): array => [
            'id' => $option->id,
            'name' => $option->name,
            'type' => $option->type,
            'group_name' => $option->group_name,
            'price_adjustment' => $option->price_adjustment,
        ])->values()->all();
    }
}
