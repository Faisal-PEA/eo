@extends('layouts.admin')

@section('title', 'Pengguna')
@section('eyebrow', 'Administrasi')

@section('content')
    <form method="GET" class="toolbar">
        <input class="input grow" type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama atau email…">
        <select name="role">
            <option value="all">Semua peran</option>
            @foreach(['admin','staff','finance','customer'] as $role)
                <option value="{{ $role }}" @selected(request('role') === $role)>{{ ucfirst($role) }}</option>
            @endforeach
        </select>
        <select name="status">
            <option value="all">Semua status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="suspended" @selected(request('status') === 'suspended')>Ditangguhkan</option>
        </select>
        <button class="btn btn-sm" type="submit">Filter</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-ghost btn-sm">Reset</a>
    </form>

    <div class="panel" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama</th><th>Kontak</th><th>Peran</th><th>Status</th><th class="num">Pesanan</th><th>Bergabung</th><th></th></tr></thead>
                <tbody>
                @forelse($users as $user)
                    <tr>
                        <td><a href="{{ route('admin.users.show', $user->id) }}" style="font-weight:600">{{ $user->name }}</a></td>
                        <td>
                            {{ $user->email }}
                            <div style="font-size:11px;color:var(--muted)">{{ $user->telepon ?: '—' }}</div>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.updateRole', $user->id) }}" style="display:flex;gap:6px;align-items:center">
                                @csrf @method('PUT')
                                <select name="role" style="width:auto;padding:6px 8px;font-size:12px" onchange="this.form.submit()" @disabled($user->id === auth()->id())>
                                    @foreach(['admin','staff','finance','customer'] as $role)
                                        <option value="{{ $role }}" @selected($user->role === $role)>{{ ucfirst($role) }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td><span class="badge {{ $user->status === 'active' ? 'badge-ok' : 'badge-danger' }}">{{ $user->status }}</span></td>
                        <td class="num">{{ $user->pesanans_count }}</td>
                        <td style="font-size:12px;color:var(--muted)">{{ $user->created_at?->format('d M Y') }}</td>
                        <td><a href="{{ route('admin.users.show', $user->id) }}" class="btn btn-ghost btn-sm">Kelola</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty"><div class="serif">Tidak ada pengguna</div></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $users->links() }}
@endsection
