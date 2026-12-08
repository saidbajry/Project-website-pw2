<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\Validasi;

class AccountController extends Controller
{
    public function form()
    {
        return view('akun.password');
    }

    public function update(Request $r)
    {
        $r->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', 'different:current_password', Validasi::password()],
        ], Validasi::passwordMessages() + [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
        ]);
        $forced = (bool) $r->user()->must_change_password;
        $r->user()->update(['password' => $r->input('password'), 'must_change_password' => false]);
        if ($forced) {
            $home = ['customer' => 'pelanggan.dashboard', 'staff' => 'sim.dashboard', 'owner' => 'eksekutif.dashboard'][$r->user()->role];
            return redirect()->route($home)->with('ok', 'Kata sandi baru tersimpan. Selamat datang kembali.');
        }
        return back()->with('ok', 'Kata sandi berhasil diganti.');
    }
}
