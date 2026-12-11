<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    private const BERANDA = ['mahasiswa' => 'mahasiswa.beranda', 'konselor' => 'konselor.jadwal', 'admin' => 'admin.dashboard'];

    // Akun yang boleh dipakai login demo, per peran: kolom pengenal => daftar nilai (dari DummySeeder)
    private const DEMO = [
        'mahasiswa' => ['nim', ['1202220137', '1202220045']],
        'konselor' => ['email', ['nurul.astria@telkomuniversity.ac.id', 'gelius.anto@telkomuniversity.ac.id', 'rahmi.dahnan@telkomuniversity.ac.id', 'magdalena.hanoum@telkomuniversity.ac.id', 'nina.ratna@telkomuniversity.ac.id']],
        'admin' => ['email', ['admin.konseling@telkomuniversity.ac.id']],
    ];

    // shortcut: SSO Microsoft belum dipasang; di local/testing atau DEMO_LOGIN=true langsung masuk sebagai akun demo. Ganti dengan Socialite (microsoft-azure).
    public function sso(Request $request)
    {
        abort_unless(app()->environment('local', 'testing') || config('app.demo_login'), 404);
        $peran = in_array($request->query('peran'), ['konselor', 'admin'], true) ? $request->query('peran') : 'mahasiswa';
        [$kolom, $daftar] = self::DEMO[$peran];
        $akun = User::where('peran', $peran)->whereIn($kolom, $daftar)
            ->when($peran === 'konselor', fn ($q) => $q->whereHas('konselor', fn ($k) => $k->where('aktif', true)))
            ->get()->sortBy(fn ($u) => array_search($u->$kolom, $daftar))->values();
        // Hanya satu akun demo (admin): langsung masuk tanpa halaman pilih akun
        if (! $request->filled('akun') && $akun->count() !== 1) {
            return $akun->isEmpty() ? redirect()->route('masuk.gagal') : view('auth.pilih-akun', ['akun' => $akun, 'peran' => $peran, 'kolom' => $kolom]);
        }
        $user = $request->filled('akun') ? $akun->firstWhere($kolom, (string) $request->query('akun')) : $akun->first();
        if (! $user) {
            return redirect()->route('masuk.gagal');
        }
        Auth::login($user);
        $request->session()->regenerate();
        if ($peran === 'admin') {
            AuditLog::catat('login_admin', 'pengguna', $user->id);
        }

        return redirect()->intended(route(self::BERANDA[$peran]));
    }

    public function keluar(Request $request)
    {
        $admin = $request->user()?->peran === 'admin';
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($admin ? 'admin.masuk' : 'masuk');
    }
}
