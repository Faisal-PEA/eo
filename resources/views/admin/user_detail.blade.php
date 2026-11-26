@extends('layouts.admin')

@section('title', $user->name)
@section('eyebrow', 'Pengguna · ' . ucfirst($user->role))

@section('actions')
    <a href="{{ route('admin.users.index') }}" class="btn btn-ghost btn-sm">Kembali</a>
@endsection

@section('content')
    <div class="grid-2">
        <div class="stack">
            <div class="panel">
                <div class="panel-head"><h2>Pesanan</h2><span class="badge {{ $user->status === 'active' ? 'badge-ok' : 'badge-danger' }}">{{ $user->status }}</span></div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Kode</th><th>Acara</th><th class="num">Total</th><th class="num">Sisa</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse($user->pesanans as $p)
                            <tr>
                                <td><a href="{{ route('admin.pesanan.detail', $p->id) }}">{{ $p->kode_pesanan }}</a></td>
                                <td>{{ $p->tanggal_event?->format('d M Y') }}</td>
                                <td class="num">{{ rupiah($p->total_harga) }}</td>
                                <td class="num">{{ rupiah($p->remaining) }}</td>
                                <td><span class="badge {{ $p->status === 'cancelled' ? 'badge-danger' : 'badge-neutral' }}">{{ $p->status_label }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">Belum ada pesanan.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Ubah data</h2></div>
                <form method="POST" action="{{ route('admin.users.update', $user->id) }}">
                    @csrf @method('PUT')
                    <div class="form-grid">
                        <div class="field"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
                        <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
                        <div class="field"><label for="telepon">Telepon</label><input id="telepon" name="telepon" value="{{ old('telepon', $user->telepon) }}"></div>
                        <div class="field">
                            <label for="status">Status</label>
                            <select id="status" name="status" required>
                                <option value="active" @selected($user->status === 'active')>Aktif</option>
                                <option value="suspended" @selected($user->status === 'suspended')>Ditangguhkan</option>
                            </select>
                        </div>
                        <div class="field full"><label for="alamat">Alamat</label><textarea id="alamat" name="alamat" rows="2">{{ old('alamat', $user->alamat) }}</textarea></div>
                    </div>
                    <button class="btn" type="submit">Simpan</button>
                </form>
            </div>
        </div>

        <div class="stack">
            <div class="panel">
                <div class="panel-head"><h2>Ringkasan</h2></div>
                <dl class="kv">
                    <dt>Email</dt><dd>{{ $user->email }}</dd>
                    <dt>Telepon</dt><dd>{{ $user->telepon ?: '—' }}</dd>
                    <dt>Alamat</dt><dd>{{ $user->alamat ?: '—' }}</dd>
                    <dt>Bergabung</dt><dd>{{ $user->created_at?->format('d M Y') }}</dd>
                    <dt>Login terakhir</dt><dd>{{ $user->last_login_at?->diffForHumans() ?? '—' }}</dd>
                    <dt>Total belanja</dt><dd class="money">{{ rupiah($totalBelanja) }}</dd>
                    <dt>Total dibayar</dt><dd class="money">{{ rupiah($totalBayar) }}</dd>
                </dl>
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Peran</h2></div>
                <form method="POST" action="{{ route('admin.users.updateRole', $user->id) }}">
                    @csrf @method('PUT')
                    <div class="field">
                        <select name="role">
                            @foreach(['admin','staff','finance','customer'] as $role)
                                <option value="{{ $role }}" @selected($user->role === $role)>{{ ucfirst($role) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-block" type="submit">Ubah peran</button>
                </form>
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Zona berbahaya</h2></div>
                <p style="font-size:13px;color:var(--muted)">Pengguna dipindahkan ke sampah, bukan dihapus permanen.</p>
                <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" onsubmit="return confirm('Pindahkan pengguna ini ke sampah?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-ghost btn-block" type="submit" style="color:var(--danger);border-color:#e4c4bd">Pindahkan ke sampah</button>
                </form>
            </div>
        </div>
    </div>
@endsection
