@extends('layouts.admin')

@section('title', 'Ringkasan')
@section('eyebrow', 'Hari ini, ' . now()->translatedFormat('d F Y'))

@section('actions')
    <a href="{{ route('admin.pesanan.index') }}" class="btn btn-ghost btn-sm">Semua pesanan</a>
    @if(auth()->user()->canManageFinance())
        <a href="{{ route('admin.laporan') }}" class="btn btn-sm">Buka laporan</a>
    @endif
@endsection

@section('content')
    <div class="stat-grid">
        <div class="stat">
            <div class="k">Total Pesanan</div>
            <div class="v">{{ number_format($totalPesanan) }}</div>
            <div class="n">{{ $pesananPending }} menunggu / DP</div>
        </div>
        <div class="stat">
            <div class="k">Pendapatan Terverifikasi</div>
            <div class="v" style="font-size:clamp(20px,2.2vw,28px)">{{ rupiah($totalPendapatan) }}</div>
            <div class="n">Piutang {{ rupiah(max(0,$piutang)) }}</div>
        </div>
        <div class="stat">
            <div class="k">Customer</div>
            <div class="v">{{ number_format($totalCustomer) }}</div>
            <div class="n">Akun terdaftar</div>
        </div>
        <div class="stat">
            <div class="k">Paket Aktif</div>
            <div class="v">{{ number_format($totalPaket) }}</div>
            <div class="n">Katalog publik</div>
        </div>
        <div class="stat">
            <div class="k">Lead Baru</div>
            <div class="v">{{ number_format($leadBaru) }}</div>
            <div class="n"><a href="{{ route('admin.leads.index') }}" style="color:var(--accent)">Lihat calon klien →</a></div>
        </div>
    </div>

    <div class="grid-2">
        <div class="stack">
            <div class="panel">
                <div class="panel-head">
                    <h2>Pesanan terbaru</h2>
                    <a href="{{ route('admin.pesanan.index') }}" class="eyebrow">Lihat semua</a>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Kode</th><th>Customer</th><th>Acara</th><th>Status</th><th class="num">Nilai</th></tr></thead>
                        <tbody>
                        @forelse($pesananTerbaru as $p)
                            <tr>
                                <td><a href="{{ route('admin.pesanan.detail', $p->id) }}">{{ $p->kode_pesanan }}</a></td>
                                <td>{{ $p->user?->name ?? '—' }}</td>
                                <td>{{ $p->tanggal_event?->format('d M Y') }}</td>
                                <td><span class="badge {{ $p->status === 'pending' ? 'badge-pending' : ($p->status === 'dp_paid' ? 'badge-dp' : ($p->status === 'cancelled' ? 'badge-danger' : 'badge-ok')) }}">{{ $p->status_label }}</span></td>
                                <td class="num">{{ rupiah($p->total_harga) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">Belum ada pesanan.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Arus pesanan {{ date('Y') }}</h2></div>
                @php($max = max(1, max($grafikPesanan)))
                <div style="display:grid;grid-template-columns:repeat(12,1fr);gap:6px;align-items:end;height:140px">
                    @foreach($grafikPesanan as $i => $count)
                        <div title="{{ $count }} pesanan" style="display:flex;flex-direction:column;justify-content:flex-end;height:100%">
                            <div style="background:{{ $i+1 === now()->month ? 'var(--accent)' : 'var(--sand-deep)' }};height:{{ max(3, round($count / $max * 100)) }}%;min-height:3px"></div>
                        </div>
                    @endforeach
                </div>
                <div style="display:grid;grid-template-columns:repeat(12,1fr);gap:6px;margin-top:6px">
                    @foreach(range(1,12) as $m)<div style="font-size:9px;color:var(--muted);text-align:center">{{ $m }}</div>@endforeach
                </div>
            </div>
        </div>

        <div class="stack">
            <div class="panel">
                <div class="panel-head"><h2>Perlu tindakan</h2></div>
                @if(auth()->user()->canManageFinance())
                    @forelse($pembayaranPending as $pay)
                        <div style="padding:12px 0;border-bottom:1px solid var(--line)">
                            <div style="display:flex;justify-content:space-between;gap:10px">
                                <a href="{{ route('admin.pesanan.detail', $pay->pesanan_id) }}">{{ $pay->pesanan?->kode_pesanan }}</a>
                                <span class="money">{{ rupiah($pay->nominal) }}</span>
                            </div>
                            <div style="font-size:12px;color:var(--muted)">{{ $pay->metode }} · {{ strtoupper($pay->jenis) }} · {{ $pay->created_at?->diffForHumans() }}</div>
                        </div>
                    @empty
                        <p style="color:var(--muted);font-size:13.5px;margin:0">Tidak ada pembayaran menunggu.</p>
                    @endforelse
                    <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-ghost btn-sm btn-block" style="margin-top:14px">Verifikasi pembayaran</a>
                @else
                    <p style="color:var(--muted);font-size:13.5px;margin:0">Akses keuangan dibatasi untuk peran Anda.</p>
                @endif
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Acara terdekat</h2></div>
                @forelse($upcoming as $p)
                    <div style="padding:10px 0;border-bottom:1px solid var(--line)">
                        <div style="display:flex;justify-content:space-between;gap:10px">
                            <strong style="font-size:13.5px">{{ $p->tanggal_event?->format('d M') }}</strong>
                            <span style="font-size:12px;color:var(--muted)">{{ $p->lokasi }}</span>
                        </div>
                        <div style="font-size:13px"><a href="{{ route('admin.pesanan.detail', $p->id) }}">{{ $p->kode_pesanan }}</a> · {{ $p->user?->name }}</div>
                    </div>
                @empty
                    <p style="color:var(--muted);font-size:13.5px;margin:0">Belum ada acara mendatang.</p>
                @endforelse
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Status</h2></div>
                @foreach($statusCounts as $status => $count)
                    <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13.5px">
                        <span>{{ \App\Models\Pesanan::STATUSES[$status] ?? $status }}</span>
                        <strong>{{ $count }}</strong>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
