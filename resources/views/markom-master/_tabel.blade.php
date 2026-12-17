{{-- Partial tabel master markom. Variabel: $items, $type ('jenis'|'voucher'), $showUsage (bool) --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light text-secondary">
            <tr>
                <th>Nama</th>
                <th class="text-center" style="width: 90px;">Aktif</th>
                <th class="text-center" style="width: 110px;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                @php $formId = "form-{$type}-{$item->id}"; @endphp
                <tr>
                    <td>
                        <input form="{{ $formId }}" type="text" name="nama" maxlength="100" required
                               class="form-control form-control-sm" value="{{ $item->nama }}">
                        @if($showUsage && $item->evaluasis_count > 0)
                            <div class="form-text">Dipakai di {{ $item->evaluasis_count }} evaluasi</div>
                        @endif
                    </td>
                    <td class="text-center">
                        <input form="{{ $formId }}" type="checkbox" name="is_active" value="1" class="form-check-input"
                               {{ $item->is_active ? 'checked' : '' }}>
                    </td>
                    <td class="text-center text-nowrap">
                        <form id="{{ $formId }}" method="POST" action="{{ route('markom-master.update', [$type, $item->id]) }}" class="d-inline">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="btn btn-sm btn-outline-primary" title="Simpan"><i class="fas fa-save"></i></button>
                        </form>
                        <form method="POST" action="{{ route('markom-master.destroy', [$type, $item->id]) }}" class="d-inline"
                              onsubmit="return confirm('Hapus data ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center text-muted py-3">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
