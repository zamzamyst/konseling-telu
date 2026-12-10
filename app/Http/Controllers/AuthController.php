<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const BERANDA = ['mahasiswa' => 'mahasiswa.beranda', 'konselor' => 'konselor.jadwal', 'admin' => 'admin.beranda'];

    // Akun mahasiswa yang boleh dipakai login demo (NIM dari DummySeeder)
    private const DEMO_MAHASISWA = ['1202220137', '1202220045'];

    // shortcut: SSO Microsoft belum dipasang; di local/testing atau DEMO_LOGIN=true langsung masuk sebagai akun demo. Ganti dengan Socialite (microsoft-azure).
    public function sso(Request $request)
    {
        abort_unless(app()->environment('local', 'testing') || config('app.demo_login'), 404);
        $peran = $request->query('peran') === 'konselor' ? 'konselor' : 'mahasiswa';
        if ($peran === 'mahasiswa') {
            $akun = User::where('peran', 'mahasiswa')->whereIn('nim', self::DEMO_MAHASISWA)->get()
                ->sortBy(fn ($u) => array_search($u->nim, self::DEMO_MAHASISWA))->values();
            if (! $request->filled('akun')) {
                return $akun->isEmpty() ? redirect()->route('masuk.gagal') : view('auth.pilih-akun', ['akun' => $akun]);
            }
        }
        $user = $peran === 'konselor'
            ? User::where('peran', 'konselor')->whereHas('konselor', fn ($q) => $q->where('aktif', true))->orderBy('id')->first()
            : $akun->firstWhere('nim', (string) $request->query('akun'));
        if (! $user) {
            return redirect()->route('masuk.gagal');
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route(self::BERANDA[$peran]);
    }

    public function admin(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($data + ['peran' => 'admin'])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }
        $request->session()->regenerate();
        AuditLog::catat('login_admin', 'pengguna', Auth::id());

        return redirect()->intended(route('admin.beranda'));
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
