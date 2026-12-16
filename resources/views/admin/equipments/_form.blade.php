@php($editing = isset($equipment))
<form class="panel form-card" method="POST" action="{{ $editing ? route('admin.equipments.update', $equipment) : route('admin.equipments.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="form-grid">
        <div class="field"><label for="code">Kode inventaris</label><input class="control" id="code" name="code" maxlength="50" value="{{ old('code', $equipment->code ?? '') }}" placeholder="LAB-PRJ-001" required>@error('code')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="name">Nama alat</label><input class="control" id="name" name="name" maxlength="255" value="{{ old('name', $equipment->name ?? '') }}" placeholder="Nama perangkat" required>@error('name')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="category">Kategori</label><input class="control" id="category" name="category" maxlength="100" value="{{ old('category', $equipment->category ?? '') }}" placeholder="Contoh: Jaringan" required>@error('category')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="total_stock">Total stok</label><input class="control" id="total_stock" name="total_stock" type="number" min="0" step="1" value="{{ old('total_stock', $equipment->total_stock ?? 0) }}" required>@error('total_stock')<span class="error-text">{{ $message }}</span>@enderror</div>
        <div class="field field-full"><label for="condition">Kondisi alat</label>
            <select class="control" id="condition" name="condition" required>
                <option value="baik" @selected(old('condition', $equipment->condition ?? '') === 'baik')>Baik</option>
                <option value="rusak_ringan" @selected(old('condition', $equipment->condition ?? '') === 'rusak_ringan')>Rusak ringan</option>
            </select>
            @error('condition')<span class="error-text">{{ $message }}</span>@enderror
        </div>
    </div>
    <div class="form-actions"><a class="btn btn-light" href="{{ route('admin.equipments.index') }}">Batal</a><button class="btn btn-primary" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan alat' }}</button></div>
</form>
