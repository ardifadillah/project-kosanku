@php
    $isError = $item
        ? old('_form') === 'pengeluaran-edit-'.$item->id
        : old('_form') === 'pengeluaran-create';
@endphp

<div class="form-grid">
    <div class="mb-3">
        <label for="{{ $prefix }}_tanggal">
            Tanggal <span class="required-mark" aria-hidden="true">*</span>
        </label>

        <input type="date"
               id="{{ $prefix }}_tanggal"
               name="tanggal"
               class="form-control @if($isError) @error('tanggal') is-invalid @enderror @endif"
               value="{{ $isError ? old('tanggal') : ($item?->tanggal?->format('Y-m-d') ?? now()->toDateString()) }}"
               required>

        @if($isError)
            @error('tanggal')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        @endif
    </div>

    <div class="mb-3">
        <label for="{{ $prefix }}_kategori">
            Kategori <span class="required-mark" aria-hidden="true">*</span>
        </label>

        <select id="{{ $prefix }}_kategori"
                name="kategori"
                class="form-select @if($isError) @error('kategori') is-invalid @enderror @endif"
                required>
            @foreach($kategori as $nilai => $label)
                <option value="{{ $nilai }}"
                    @selected(($isError ? old('kategori') : $item?->kategori) === $nilai)>
                    {{ $label }}
                </option>
            @endforeach
        </select>

        @if($isError)
            @error('kategori')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        @endif
    </div>

    <div class="mb-3">
        <label for="{{ $prefix }}_keterangan">
            Keterangan <span class="required-mark" aria-hidden="true">*</span>
        </label>

        <input type="text"
               id="{{ $prefix }}_keterangan"
               name="keterangan"
               class="form-control @if($isError) @error('keterangan') is-invalid @enderror @endif"
               value="{{ $isError ? old('keterangan') : $item?->keterangan }}"
               placeholder="Contoh: Tagihan air bulan ini"
               maxlength="255"
               required>

        @if($isError)
            @error('keterangan')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        @endif
    </div>

    <div class="mb-3">
        <label for="{{ $prefix }}_jumlah">
            Jumlah (Rp) <span class="required-mark" aria-hidden="true">*</span>
        </label>

        <input type="number"
               id="{{ $prefix }}_jumlah"
               name="jumlah"
               class="form-control @if($isError) @error('jumlah') is-invalid @enderror @endif"
               value="{{ $isError ? old('jumlah') : ($item ? (float) $item->jumlah : null) }}"
               min="1"
               step="1"
               inputmode="numeric"
               placeholder="Contoh: 250000"
               required>

        @if($isError)
            @error('jumlah')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        @endif
    </div>
</div>
