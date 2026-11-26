@extends('layouts.admin')

@section('title', 'Aktivitas')
@section('eyebrow', 'Administrasi')

@section('content')
    <form method="GET" class="toolbar">
        <input class="input grow" type="search" name="search" value="{{ request('search') }}" placeholder="Cari deskripsi, aksi, IP…">
        <select name="action">
            <option value="">Semua aksi</option>
            @foreach($actions as $action)
                <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
            @endforeach
        </select>
        <input class="input" type="date" name="date_from" value="{{ request('date_from') }}">
        <input class="input" type="date" name="date_to" value="{{ request('date_to') }}">
        <button class="btn btn-sm" type="submit">Filter</button>
        <a href="{{ route('admin.activity') }}" class="btn btn-ghost btn-sm">Reset</a>
    </form>

    <div class="panel" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Waktu</th><th>Aksi</th><th>Deskripsi</th><th>Pelaku</th><th>IP</th></tr></thead>
                <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td style="font-size:12px;white-space:nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                        <td><span class="badge badge-neutral">{{ $log->action }}</span></td>
                        <td style="font-size:13px">{{ $log->description }}</td>
                        <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td style="font-size:12px;color:var(--muted)">{{ $log->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty">Belum ada aktivitas.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $logs->links() }}
@endsection
