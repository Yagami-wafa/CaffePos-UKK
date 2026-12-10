@extends('layouts.panel')

@section('title', 'Kelola Stok & Menu')

@section('content')
    <div class="section-head">
        <div>
            <p class="mb-1 text-[9px] font-bold text-[#88928a]">HAK PEMILIK</p>
            <h1 class="m-0 font-display text-2xl font-extrabold leading-tight max-[650px]:text-xl">Stok &amp; menu</h1>
            <p class="m-0 mt-1 text-sm text-muted">Tambah, ubah, hapus menu, dan catat mutasi stok.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.orders.index') }}" class="btn-secondary">Riwayat pesanan</a>
            <a href="{{ route('admin.users.index') }}" class="btn-secondary">Kelola akun</a>
        </div>
    </div>

    <section class="card mb-6" aria-labelledby="createProductTitle">
        <h2 id="createProductTitle" class="mb-1 font-display text-base font-bold">Tambah menu baru</h2>
        <p class="mb-4 text-xs text-muted">Foto JPG, PNG, atau WebP maksimal 5 MB. <span
                class="font-extrabold text-[#b34d43]">*</span> wajib diisi.</p>
        <form class="grid grid-cols-2 gap-3 max-[650px]:grid-cols-1" method="POST"
            action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
            @csrf
            <label class="field-label">Nama menu <span class="text-[#b34d43]">*</span>
                <input class="field-input" type="text" name="name" value="{{ old('name') }}" maxlength="255" required>
            </label>
            <label class="field-label">Kategori <span class="text-[#b34d43]">*</span>
                <select class="field-input" name="category" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field-label">Harga (Rp) <span class="text-[#b34d43]">*</span>
                <input class="field-input" type="text" inputmode="numeric" pattern="[0-9]+" name="price"
                    value="{{ old('price') }}" required>
            </label>
            <label class="field-label">Stok awal <span class="text-[#b34d43]">*</span>
                <input class="field-input" type="text" inputmode="numeric" pattern="[0-9]+" name="stock"
                    value="{{ old('stock', 0) }}" required>
            </label>
            <label class="field-label col-span-full max-[650px]:col-auto">Deskripsi menu <span class="text-[#b34d43]">*</span>
                <textarea class="field-input resize-y" name="description" rows="3" maxlength="2000" required>{{ old('description') }}</textarea>
            </label>
            <label class="field-label">Foto menu <span class="text-[#b34d43]">*</span>
                <input class="field-input p-2" type="file" name="image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
            </label>
            <button class="btn-primary justify-self-start self-end" type="submit">Simpan menu</button>
        </form>
    </section>

    <section class="mb-6" aria-labelledby="menuListTitle">
        <div class="section-head">
            <h2 id="menuListTitle" class="m-0 font-display text-base font-bold">Daftar menu</h2>
            <span class="text-xs text-muted">{{ $products->count() }} menu</span>
        </div>
        <div class="table-shell">
            <table class="w-full border-collapse text-left max-[650px]:min-w-[620px]">
                <thead class="table-head">
                    <tr>
                        <th class="table-cell">Menu</th>
                        <th class="table-cell">Kategori</th>
                        <th class="table-cell">Harga</th>
                        <th class="table-cell">Stok</th>
                        <th class="table-cell">Ubah</th>
                    </tr>
                </thead>
                <tbody class="text-[13px]">
                    @forelse ($products as $product)
                        <tr>
                            <td class="table-cell max-w-[320px] whitespace-normal">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $product->imageUrl() }}" alt="" loading="lazy"
                                        class="size-12 flex-none rounded bg-[#e7e5dc] object-cover">
                                    <span class="min-w-0">
                                        <strong class="block truncate">{{ $product->name }}</strong>
                                        <small class="block truncate text-muted">{{ $product->description }}</small>
                                    </span>
                                </div>
                            </td>
                            <td class="table-cell">{{ $product->category }}</td>
                            <td class="table-cell">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                            <td class="table-cell"><span
                                    class="font-extrabold {{ $product->stock === 0 ? 'text-[#b34d43]' : 'text-forest-deep' }}">{{ $product->stock }}</span>
                            </td>
                            <td class="table-cell whitespace-normal">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="btn-secondary btn-sm">Ubah</a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                                        onsubmit="return confirm('Hapus menu {{ $product->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn-danger btn-sm" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-muted">Belum ada menu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="mb-6" aria-labelledby="stockAdjustTitle">
        <div class="section-head">
            <h2 id="stockAdjustTitle" class="m-0 font-display text-base font-bold">Penyesuaian &amp; opname stok</h2>
            <span class="text-xs text-muted">Untuk opname, isi jumlah stok fisik.</span>
        </div>
        <div class="table-shell">
            <table class="w-full border-collapse text-left max-[650px]:min-w-[620px]">
                <thead class="table-head">
                    <tr>
                        <th class="table-cell">Menu</th>
                        <th class="table-cell">Stok saat ini</th>
                        <th class="table-cell">Tambah / kurangi / opname</th>
                    </tr>
                </thead>
                <tbody class="text-[13px]">
                    @forelse ($products as $product)
                        <tr>
                            <td class="table-cell">{{ $product->name }}</td>
                            <td class="table-cell"><span
                                    class="font-extrabold {{ $product->stock === 0 ? 'text-[#b34d43]' : 'text-forest-deep' }}">{{ $product->stock }}</span>
                            </td>
                            <td class="table-cell whitespace-normal">
                                <form class="flex flex-wrap items-center gap-2" method="POST"
                                    action="{{ route('admin.stock.update', $product) }}">
                                    @csrf
                                    <input class="h-[38px] w-16 rounded border border-line px-2" type="text"
                                        inputmode="numeric" pattern="[0-9]+" name="quantity" value="1"
                                        aria-label="Jumlah penyesuaian stok {{ $product->name }}" required>
                                    <input class="h-[38px] w-[180px] rounded border border-line px-2 max-[650px]:w-full"
                                        type="text" name="note" maxlength="1000" placeholder="Catatan (opsional)">
                                    <button class="btn-primary btn-sm" type="submit" name="action" value="add">Tambah</button>
                                    <button class="btn-danger btn-sm" type="submit" name="action" value="remove">Kurangi</button>
                                    <button class="btn-secondary btn-sm" type="submit" name="action" value="opname"
                                        title="Jumlah diisi stok fisik hasil hitung">Opname</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="p-8 text-center text-muted">Belum ada menu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="mb-6" aria-labelledby="stockHistoryTitle">
        <div class="section-head">
            <h2 id="stockHistoryTitle" class="m-0 font-display text-base font-bold">Riwayat mutasi stok</h2>
            <span class="text-xs text-muted">{{ $stockMovements->count() }} aktivitas terbaru</span>
        </div>
        <div class="table-shell">
            <table class="w-full border-collapse text-left max-[650px]:min-w-[760px]">
                <thead class="table-head">
                    <tr>
                        <th class="table-cell">Waktu</th>
                        <th class="table-cell">Menu</th>
                        <th class="table-cell">Jenis</th>
                        <th class="table-cell">Perubahan</th>
                        <th class="table-cell">Catatan</th>
                        <th class="table-cell">Oleh</th>
                    </tr>
                </thead>
                <tbody class="text-[13px]">
                    @forelse ($stockMovements as $movement)
                        <tr>
                            <td class="table-cell">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                            <td class="table-cell">{{ $movement->product?->name ?? 'Menu dihapus' }}</td>
                            <td class="table-cell">
                                {{ ['initial' => 'Stok awal', 'add' => 'Stok masuk', 'remove' => 'Stok keluar', 'opname' => 'Opname', 'sale' => 'Penjualan'][$movement->action] ?? $movement->action }}
                            </td>
                            <td class="table-cell">
                                {{ number_format($movement->stock_before, 0, ',', '.') }} →
                                {{ number_format($movement->stock_after, 0, ',', '.') }}</td>
                            <td class="table-cell">{{ $movement->note ?: '—' }}</td>
                            <td class="table-cell">{{ $movement->user?->name ?? 'Sistem/pelanggan' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-muted">Belum ada riwayat mutasi stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section aria-labelledby="adminOrdersTitle">
        <div class="section-head">
            <h2 id="adminOrdersTitle" class="m-0 font-display text-base font-bold">Pesanan terbaru</h2>
            <a href="{{ route('admin.orders.index') }}" class="btn-secondary btn-sm">Lihat semua riwayat</a>
        </div>
        <div class="grid gap-3 max-[400px]:gap-2">
            @forelse ($orders as $order)
                <article class="card max-[650px]:p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <span class="text-[9px] font-bold text-[#88928a]">{{ $order->order_number }}</span>
                            <h3 class="m-0 font-display text-base font-bold">{{ $order->customer_name }}</h3>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <x-stage-badge :order="$order" />
                            @if ($order->isGuestOrder())
                                <span class="badge-neutral">Tamu</span>
                            @else
                                <span class="badge-neutral">Akun</span>
                            @endif
                        </div>
                    </div>
                    <ul class="mt-3 grid list-none gap-1.5 p-0">
                        @foreach ($order->items as $item)
                            <li class="flex justify-between gap-3 text-[13px] text-[#68736b]">
                                <span>{{ $item->product_name }} × {{ $item->quantity }}</span>
                                <strong class="text-ink">Rp
                                    {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}</strong>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3 text-[11px] text-muted">
                        <span>{{ $order->payment }} · {{ $order->created_at->format('d/m/Y H:i') }}</span>
                        <strong class="text-ink">Total Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
                    </div>
                </article>
            @empty
                <div class="card text-center max-[650px]:p-6">
                    <h3 class="m-0 font-display text-base font-bold">Belum ada pesanan</h3>
                    <p class="mb-0 mt-1.5 text-[13px] text-muted">Pesanan pelanggan akan muncul di sini.</p>
                </div>
            @endforelse
        </div>
    </section>
@endsection