<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockController extends Controller
{
    /** Kategori menu yang tersedia; dipakai validasi dan bagian filter. */
    public const CATEGORIES = ['Kopi', 'Non Kopi', 'Teh', 'Makanan'];

    public function index(): View
    {
        return view('admin.dashboard', [
            'products' => Product::query()->orderBy('name')->get(),
            'orders' => Order::query()
                ->with('items.product')
                ->latest()
                ->limit(15)
                ->get(),
            'stockMovements' => StockMovement::query()
                ->with(['product', 'user'])
                ->latest()
                ->limit(100)
                ->get(),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'description' => ['required', 'string', 'max:2000'],
            'stock' => ['required', 'integer', 'min:0', 'max:10000'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $path = $data['image']->store('products', 'public');
        if ($path === false) {
            throw new \RuntimeException('Foto menu gagal disimpan. Periksa izin folder penyimpanan.');
        }

        DB::transaction(function () use ($data, $path, $request): void {
            $product = Product::query()->create([
                'name' => $data['name'],
                'category' => $data['category'],
                'price' => $data['price'],
                'description' => $data['description'],
                'stock' => $data['stock'],
                'image' => $path,
            ]);

            StockMovement::query()->create([
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'action' => 'initial',
                'quantity' => $data['stock'],
                'stock_before' => 0,
                'stock_after' => $data['stock'],
                'note' => 'Stok awal saat menu dibuat',
            ]);
        });

        return back()->with('status', 'Menu '.$data['name'].' berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product,
            'categories' => self::CATEGORIES,
        ]);
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            'description' => ['required', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $product->fill([
            'name' => $data['name'],
            'category' => $data['category'],
            'price' => $data['price'],
            'description' => $data['description'],
        ]);

        $oldImage = $product->image;

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            if ($path === false) {
                throw new \RuntimeException('Foto menu gagal disimpan. Periksa izin folder penyimpanan.');
            }
            $product->image = $path;
        }

        $product->save();

        if ($product->wasChanged('image') && ! str_starts_with($oldImage, 'photo-') && ! filter_var($oldImage, FILTER_VALIDATE_URL)) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('admin.dashboard')->with('status', 'Menu '.$product->name.' berhasil diperbarui.');
    }

    public function destroyProduct(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            return back()->with('error', 'Menu '.$product->name.' pernah dipesan, jadi hanya bisa dinonaktifkan lewat stok 0. Riwayat pesanan tidak boleh hilang.');
        }

        $name = $product->name;
        $image = $product->image;

        DB::transaction(function () use ($product): void {
            StockMovement::query()->where('product_id', $product->id)->delete();
            $product->delete();
        });

        if (! str_starts_with($image, 'photo-') && ! filter_var($image, FILTER_VALIDATE_URL)) {
            Storage::disk('public')->delete($image);
        }

        return back()->with('status', 'Menu '.$name.' dihapus.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:add,remove,opname'],
            'quantity' => ['required', 'integer', 'min:0', 'max:10000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['action'] !== 'opname' && $data['quantity'] < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah penyesuaian harus lebih dari nol.',
            ]);
        }

        DB::transaction(function () use ($data, $product, $request): void {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
            $stockBefore = $lockedProduct->stock;

            if ($data['action'] === 'remove' && $lockedProduct->stock < $data['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok tidak cukup untuk dikurangi sebanyak itu.',
                ]);
            }

            $lockedProduct->stock = match ($data['action']) {
                'add' => $stockBefore + $data['quantity'],
                'remove' => $stockBefore - $data['quantity'],
                'opname' => $data['quantity'],
            };
            $lockedProduct->save();

            StockMovement::query()->create([
                'product_id' => $lockedProduct->id,
                'user_id' => $request->user()->id,
                'action' => $data['action'],
                'quantity' => $data['quantity'],
                'stock_before' => $stockBefore,
                'stock_after' => $lockedProduct->stock,
                'note' => $data['note'] ?? null,
            ]);
        });

        return back()->with(
            'status',
            $data['action'] === 'opname'
                ? 'Hasil opname stok '.$product->name.' berhasil dicatat.'
                : 'Stok '.$product->name.' berhasil diperbarui.'
        );
    }
}
