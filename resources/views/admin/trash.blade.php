@extends('layouts.admin')

@section('title', 'Sampah')
@section('eyebrow', 'Administrasi')

@section('content')
    @php($groups = [
        'pesanan' => ['label' => 'Pesanan', 'items' => $pesanans, 'title' => fn($m) => $m->kode_pesanan.' · '.($m->user?->name ?? '—')],
        'paket' => ['label' => 'Paket', 'items' => $pakets, 'title' => fn($m) => $m->nama_paket],
        'galeri' => ['label' => 'Galeri', 'items' => $galeris, 'title' => fn($m) => $m->judul],
        'addon' => ['label' => 'Add-on', 'items' => $addons, 'title' => fn($m) => $m->nama_addon],
        'lead' => ['label' => 'Lead', 'items' => $leads, 'title' => fn($m) => $m->nama.' · '.$m->email],
        'user' => ['label' => 'Pengguna', 'items' => $users, 'title' => fn($m) => $m->name.' · '.$m->email],
    ])

    <div class="stack">
        @foreach($groups as $type => $group)
            <div class="panel">
                <div class="panel-head"><h2>{{ $group['label'] }}</h2><span class="eyebrow">{{ $group['items']->count() }} item</span></div>
                @if($group['items']->isEmpty())
                    <p style="color:var(--muted);font-size:13.5px;margin:0">Tidak ada data di sampah.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Data</th><th>Dihapus</th><th></th></tr></thead>
                            <tbody>
                            @foreach($group['items'] as $item)
                                <tr>
                                    <td>{{ $group['title']($item) }}</td>
                                    <td style="font-size:12px;color:var(--muted)">{{ $item->deleted_at?->diffForHumans() }}</td>
                                    <td>
                                        <div class="actions">
                                            <form method="POST" action="{{ route('admin.trash.restore') }}">
                                                @csrf
                                                <input type="hidden" name="type" value="{{ $type }}">
                                                <input type="hidden" name="id" value="{{ $item->id }}">
                                                <button class="btn btn-ghost btn-sm" type="submit">Pulihkan</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.trash.destroy') }}" onsubmit="return confirm('Hapus permanen? Tindakan ini tidak bisa dibatalkan.')">
                                                @csrf @method('DELETE')
                                                <input type="hidden" name="type" value="{{ $type }}">
                                                <input type="hidden" name="id" value="{{ $item->id }}">
                                                <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--danger)">Hapus permanen</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endsection
