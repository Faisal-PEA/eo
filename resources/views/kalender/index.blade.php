@extends('layouts.app')

@section('title', 'Kalender Ketersediaan')

@section('content')
    @php
        $prev = $start->copy()->subMonth();
        $next = $start->copy()->addMonth();
        $waLink = wa_url($site['phone'] ?? config('eventku.phone'), 'Halo, saya ingin cek ketersediaan tanggal acara.');
    @endphp

    <section class="section" style="padding-top:64px">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Kalender acara</div>
                    <h1 style="font-size:clamp(34px,5vw,60px);margin:12px 0 14px">Cek tanggal Anda.</h1>
                    <p style="color:var(--muted);max-width:640px;font-size:16px;line-height:1.75">Tanggal bertanda hijau sudah dipesan. Tanggal lain di bulan ini masih bisa kami diskusikan. Detail klien tidak ditampilkan demi privasi.</p>
                </div>
                <a class="btn" href="{{ $waLink }}" target="_blank" rel="noopener">Tanya tanggal via WhatsApp</a>
            </div>

            <div class="panel" style="margin-top:36px;padding:26px">
                <div class="calendar-head">
                    <div>
                        <div class="eyebrow">Ketersediaan publik</div>
                        <h2>{{ $start->translatedFormat('F Y') }}</h2>
                    </div>
                    <div style="display:flex;gap:8px">
                        <a class="btn btn-ghost btn-sm" href="{{ route('kalender.index', ['month' => $prev->month, 'year' => $prev->year]) }}">Sebelumnya</a>
                        <a class="btn btn-ghost btn-sm" href="{{ route('kalender.index', ['month' => $next->month, 'year' => $next->year]) }}">Berikutnya</a>
                    </div>
                </div>

                <div class="calendar-grid">
                    @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dow)
                        <div class="calendar-dow">{{ $dow }}</div>
                    @endforeach

                    @foreach($weeks as $week)
                        @foreach($week as $day)
                            @php
                                $key = $day->toDateString();
                                $isBooked = in_array($key, $booked, true);
                                $isMuted = $day->month !== (int) $month || $day->year !== (int) $year;
                                $isToday = $key === now()->toDateString();
                            @endphp
                            <div class="cal-day {{ $isMuted ? 'is-muted' : '' }} {{ $isBooked ? 'is-booked' : '' }} {{ $isToday ? 'is-today' : '' }}">
                                <span class="cal-day-number">{{ $day->day }}</span>
                                @if(! $isMuted)
                                    <small>{{ $isBooked ? 'Terbooked' : 'Tersedia' }}</small>
                                @endif
                            </div>
                        @endforeach
                    @endforeach
                </div>

                <div class="calendar-legend" style="margin-top:18px">
                    <span><i></i> Tersedia</span>
                    <span><i class="booked"></i> Terbooked</span>
                    <span>Garis hijau = hari ini</span>
                </div>
            </div>
        </div>
    </section>
@endsection
