@extends('layouts.admin')

@section('title', 'Media')
@section('eyebrow', 'Administrasi')

@section('content')
    <div class="panel">
        <div class="panel-head"><h2>File yatim</h2><span class="eyebrow">{{ count($files) }} file</span></div>
        <p style="font-size:13px;color:var(--muted);margin-top:0">File di folder unggahan yang tidak lagi dirujuk oleh paket, galeri, atau pembayaran. Periksa sebelum menghapus.</p>
        @if($files->isEmpty())
            <div class="empty">Tidak ada file yatim.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>File</th><th>Folder</th><th class="num">Ukuran</th><th>Diubah</th><th></th></tr></thead>
                    <tbody>
                    @foreach($files as $file)
                        <tr>
                            <td>{{ $file['name'] }}</td>
                            <td>{{ $file['folder'] }}</td>
                            <td class="num">{{ number_format($file['size'] / 1024, 1) }} KB</td>
                            <td style="font-size:12px;color:var(--muted)">{{ date('d M Y H:i', $file['modified']) }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.media.destroy') }}" onsubmit="return confirm('Hapus file ini?')">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="folder" value="{{ $file['folder'] }}">
                                    <input type="hidden" name="name" value="{{ $file['name'] }}">
                                    <button class="btn btn-ghost btn-sm" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
