@extends('layouts.admin')

@section('title', 'Pengaturan')
@section('eyebrow', 'Administrasi')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" class="panel" style="max-width:900px">
        @csrf @method('PUT')
        <div class="panel-head"><h2>Identitas</h2></div>
        <div class="form-grid">
            <div class="field"><label for="company_name">Nama perusahaan</label><input id="company_name" name="company_name" value="{{ old('company_name', $values['company_name']) }}" required></div>
            <div class="field"><label for="company_legal">Nama legal</label><input id="company_legal" name="company_legal" value="{{ old('company_legal', $values['company_legal']) }}"></div>
            <div class="field full"><label for="tagline">Tagline</label><input id="tagline" name="tagline" value="{{ old('tagline', $values['tagline']) }}"></div>
        </div>

        <hr class="rule" style="margin:26px 0">
        <div class="panel-head"><h2>Kontak</h2></div>
        <div class="form-grid">
            <div class="field"><label for="phone">Telepon</label><input id="phone" name="phone" value="{{ old('phone', $values['phone']) }}"></div>
            <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $values['email']) }}"></div>
            <div class="field"><label for="instagram">Instagram</label><input id="instagram" name="instagram" value="{{ old('instagram', $values['instagram']) }}"></div>
            <div class="field full"><label for="address">Alamat</label><textarea id="address" name="address" rows="2">{{ old('address', $values['address']) }}</textarea></div>
        </div>

        <hr class="rule" style="margin:26px 0">
        <div class="panel-head"><h2>Pembayaran</h2></div>
        <div class="form-grid">
            <div class="field"><label for="dp_percent">Persentase DP</label><input id="dp_percent" type="number" name="dp_percent" min="1" max="100" value="{{ old('dp_percent', $values['dp_percent']) }}" required><div class="help">Berlaku untuk pesanan baru.</div></div>
            <div class="field full"><label for="bank_accounts">Rekening bank</label><textarea id="bank_accounts" name="bank_accounts" rows="3">{{ old('bank_accounts', $values['bank_accounts']) }}</textarea><div class="help">Satu rekening per baris.</div></div>
        </div>

        <hr class="rule" style="margin:26px 0">
        <div class="panel-head"><h2>Notifikasi</h2></div>
        <div class="field"><label class="check"><input type="checkbox" name="notify_email" value="1" @checked((string) $values['notify_email'] === '1')> Kirim email saat status pesanan berubah</label></div>

        <button class="btn" type="submit">Simpan pengaturan</button>
    </form>
@endsection
