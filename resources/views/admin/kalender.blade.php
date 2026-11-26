@extends('layouts.admin')

@section('title', 'Kalender Acara')
@section('eyebrow', 'Operasional')

@php
    $months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $prev = $start->copy()->subMonth();
    $next = $start->copy()->addMonth();
    $daysInMonth = $start->daysInMonth;
    $firstDow = $start->dayOfWeek;
@endphp

@section('actions')
    <a class="btn btn-ghost btn-sm" href="{{ route('admin.kalender', ['month' => $prev->month, 'year' => $prev->year]) }}">← {{ $months[$prev->month - 1] }}</a>
    <a class="btn btn-ghost btn-sm" href="{{ route('admin.kalender', ['month' => $next->month, 'year' => $next->year]) }}">{{ $months[$next->month - 1] }} →</a>
@endsection

@section('content')
    <div class="panel" style="padding:0">
        <div style="display:grid;grid-template-columns:repeat(7,1fr);border-bottom:1px solid var(--line)">
            @foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $day)
                <div class="eyebrow" style="padding:10px 12px;border-right:1px solid var(--line)">{{ $day }}</div>
            @endforeach
        </div>
        <div style="display:grid;grid-template-columns:repeat(7,1fr)">
            @for($i = 0; $i < ($firstDow === 0 ? 6 : $firstDow - 1); $i++)
                <div style="min-height:120px;border-right:1px solid var(--line);border-bottom:1px solid var(--line);background:#fcfaf6"></div>
            @endfor

            @for($day = 1; $day <= $daysInMonth; $day++)
                @php
                    $date = $start->copy()->day($day);
                    $key = $date->format('Y-m-d');
                    $items = $pesanans->get($key, collect());
                    $isToday = $date->isToday();
                @endphp
                <div style="min-height:120px;border-right:1px solid var(--line);border-bottom:1px solid var(--line);padding:8px 9px;{{ $isToday ? 'background:#fbf1eb' : '' }}">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                        <span style="font-family:var(--serif);font-size:15px;{{ $isToday ? 'color:var(--accent-dark);font-weight:600' : '' }}">{{ $day }}</span>
                        @if($items->count() > 1)<span class="badge badge-danger" title="Bentrok jadwal">{{ $items->count() }}</span>@endif
                    </div>
                    @foreach($items->take(3) as $item)
                        <a href="{{ route('admin.pesanan.detail', $item->id) }}" style="display:block;font-size:11px;line-height:1.35;padding:3px 5px;margin-bottom:3px;background:var(--sand);border-left:2px solid var(--accent);color:var(--ink-soft);overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $item->kode_pesanan }} · {{ $item->lokasi }}">
                            {{ $item->kode_pesanan }}<br><span style="color:var(--muted)">{{ $item->lokasi }}</span>
                        </a>
                    @endforeach
                    @if($items->count() > 3)
                        <div style="font-size:10.5px;color:var(--muted)">+{{ $items->count() - 3 }} lagi</div>
                    @endif
                </div>
            @endfor

            @php($used = ($firstDow === 0 ? 6 : $firstDow - 1) + $daysInMonth)
            @for($i = $used; $i % 7 !== 0; $i++)
                <div style="min-height:120px;border-right:1px solid var(--line);border-bottom:1px solid var(--line);background:#fcfaf6"></div>
            @endfor
        </div>
    </div>

    @if($conflicts->isNotEmpty())
        <div class="panel" style="margin-top:20px">
            <div class="panel-head"><h2>Tanggal bentrok</h2></div>
            @foreach($conflicts as $date => $items)
                <div style="padding:8px 0;border-bottom:1px solid var(--line);font-size:13.5px">
                    <strong>{{ \Carbon\Carbon::parse($date)->format('d M Y') }}</strong> — {{ $items->count() }} acara
                    <div style="font-size:12px;color:var(--muted)">{{ $items->pluck('kode_pesanan')->join(', ') }}</div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
