<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Activity;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public const FIELDS = [
        'company_name' => ['label' => 'Nama Perusahaan', 'group' => 'profile', 'type' => 'string'],
        'company_legal' => ['label' => 'Nama Legal', 'group' => 'profile', 'type' => 'string'],
        'tagline' => ['label' => 'Tagline', 'group' => 'profile', 'type' => 'string'],
        'phone' => ['label' => 'Telepon', 'group' => 'contact', 'type' => 'string'],
        'email' => ['label' => 'Email', 'group' => 'contact', 'type' => 'string'],
        'address' => ['label' => 'Alamat', 'group' => 'contact', 'type' => 'text'],
        'instagram' => ['label' => 'Instagram', 'group' => 'contact', 'type' => 'string'],
        'dp_percent' => ['label' => 'Persentase DP', 'group' => 'payment', 'type' => 'number'],
        'bank_accounts' => ['label' => 'Rekening Bank', 'group' => 'payment', 'type' => 'text'],
        'notify_email' => ['label' => 'Kirim Notifikasi Email', 'group' => 'notification', 'type' => 'boolean'],
    ];

    public function index()
    {
        $values = [];
        foreach (self::FIELDS as $key => $meta) {
            $values[$key] = Setting::get($key, $this->default($key));
        }

        return view('admin.settings', ['fields' => self::FIELDS, 'values' => $values]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'company_name' => 'required|string|max:100',
            'email' => 'nullable|email|max:100',
            'dp_percent' => 'required|numeric|min:1|max:100',
        ]);

        foreach (self::FIELDS as $key => $meta) {
            if ($meta['type'] === 'boolean') {
                $value = $request->boolean($key) ? '1' : '0';
            } else {
                $value = (string) $request->input($key, '');
            }

            Setting::put($key, $value, $meta['type'], $meta['group'], $meta['label']);
        }

        Setting::flush();
        Activity::record('setting.updated', 'Pengaturan situs diperbarui');

        return back()->with('success', 'Pengaturan disimpan.');
    }

    private function default(string $key): mixed
    {
        return match ($key) {
            'company_name' => config('eventku.company_name', 'AKTIVAEO'),
            'company_legal' => config('eventku.company_legal', 'AKTIVAEO Creative Studio'),
            'tagline' => config('eventku.tagline', ''),
            'phone' => config('eventku.phone', ''),
            'email' => config('eventku.email', ''),
            'address' => config('eventku.address', ''),
            'instagram' => config('eventku.instagram', ''),
            'dp_percent' => (string) config('eventku.dp_percent', 30),
            'bank_accounts' => config('eventku.bank_accounts', ''),
            'notify_email' => '1',
            default => '',
        };
    }
}
