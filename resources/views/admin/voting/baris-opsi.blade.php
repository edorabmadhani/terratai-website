{{-- Satu baris pilihan jawaban di form voting. $i = indeks (atau '__i__' di <template>), $b = [id, label, gambar], $nomor = urutan tampil. --}}
@php
    $galatLabel = is_int($i) ? $errors->first("opsi.{$i}.label") : '';
    $galatGambar = is_int($i) ? $errors->first("opsi.{$i}.gambar") : '';
@endphp
<li class="rounded-xl border border-garis p-3" data-opsi-baris data-gambar-bidang>
    <div class="flex items-start gap-3">
        <img @if ($b['gambar']) src="{{ $b['gambar'] }}" @else hidden @endif data-pratinjau alt="" class="size-16 shrink-0 rounded-lg object-cover">
        <div class="min-w-0 grow space-y-2">
            @if ($b['id'])<input type="hidden" name="opsi[{{ $i }}][id]" value="{{ $b['id'] }}">@endif
            <label class="sr-only" for="opsi-{{ $i }}-label">Pilihan {{ $nomor }}</label>
            <input id="opsi-{{ $i }}-label" name="opsi[{{ $i }}][label]" value="{{ $b['label'] }}" class="input !py-1.5 text-sm" maxlength="100" placeholder="Pilihan{{ $nomor ? ' '.$nomor : '' }}" @if ($galatLabel) aria-invalid="true" @endif>
            @if ($galatLabel)<p class="galat">{{ $galatLabel }}</p>@endif
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-white/70">
                <label class="flex items-center gap-2"><x-ikon nama="image-up" class="size-4" /><span class="sr-only">Gambar pilihan {{ $nomor }}</span>
                    <input type="file" name="opsi[{{ $i }}][gambar]" accept="image/jpeg,image/png,image/webp" class="max-w-56 text-xs" data-kecilkan="1000"></label>
                @if ($b['gambar'])
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="opsi[{{ $i }}][hapus_gambar]" value="1"> Hapus gambar</label>
                @endif
            </div>
            @if ($galatGambar)<p class="galat">{{ $galatGambar }}</p>@endif
        </div>
        <button type="button" class="grid size-8 shrink-0 place-items-center rounded-lg text-white/70 hover:bg-white/5 hover:text-red-300" data-opsi-hapus hidden aria-label="Hapus pilihan"><x-ikon nama="trash-2" class="size-4" /></button>
    </div>
</li>
