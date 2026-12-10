@extends('layouts.panel')

@section('title', 'Ubah Menu')

@section('content')
    <div class="section-head">
        <div>
            <p class="mb-1 text-[9px] font-bold text-[#88928a]">UBAH MENU</p>
            <h1 class="m-0 font-display text-2xl font-extrabold leading-tight max-[650px]:text-xl">{{ $product->name }}</h1>
            <p class="m-0 mt-1 text-sm text-muted">Ubah detail menu. Stok diatur lewat penyesuaian di dashboard.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn-secondary">← Kembali</a>
    </div>

    <div class="grid grid-cols-[1fr_320px] items-start gap-5 max-[960px]:grid-cols-1">
        <form class="card grid grid-cols-2 gap-3 max-[650px]:grid-cols-1" method="POST"
            action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <label class="field-label col-span-full max-[650px]:col-auto">Nama menu <span class="text-[#b34d43]">*</span>
                <input class="field-input" type="text" name="name" value="{{ old('name', $product->name) }}" maxlength="255"
                    required>
            </label>
            <label class="field-label">Kategori <span class="text-[#b34d43]">*</span>
                <select class="field-input" name="category" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(old('category', $product->category) === $category)>{{ $category }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="field-label">Harga (Rp) <span class="text-[#b34d43]">*</span>
                <input class="field-input" type="text" inputmode="numeric" pattern="[0-9]+" name="price"
                    value="{{ old('price', $product->price) }}" required>
            </label>
            <label class="field-label col-span-full max-[650px]:col-auto">Deskripsi <span class="text-[#b34d43]">*</span>
                <textarea class="field-input resize-y" name="description" rows="4" maxlength="2000"
                    required>{{ old('description', $product->description) }}</textarea>
            </label>
            <label class="field-label col-span-full max-[650px]:col-auto">Ganti foto <span
                    class="font-normal text-muted">(kosongkan bila tidak diganti)</span>
                <input class="field-input p-2" type="file" name="image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            </label>
            <div class="col-span-full flex flex-wrap gap-2 max-[650px]:col-auto">
                <button class="btn-primary" type="submit">Simpan perubahan</button>
                <a href="{{ route('admin.dashboard') }}" class="btn-secondary">Batal</a>
            </div>
        </form>

        <aside class="card grid gap-3 text-xs text-muted">
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}"
                class="w-full rounded object-cover aspect-[4/3]">
            <dl class="grid grid-cols-2 gap-2">
                <dt>Stok sekarang</dt>
                <dd class="text-right font-bold text-ink">{{ $product->stock }}</dd>
                <dt>Total terjual</dt>
                <dd class="text-right font-bold text-ink">
                    {{ (int) $product->orderItems()->sum('quantity') }}</dd>
                <dt>Dibuat</dt>
                <dd class="text-right text-ink">{{ $product->created_at->format('d/m/Y') }}</dd>
            </dl>
            <p class="m-0">Atur stok lewat panel <strong class="text-ink">Penyesuaian stok</strong> agar riwayat mutasi
                tetap tercatat.</p>
        </aside>
    </div>
@endsection