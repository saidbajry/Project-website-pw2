@extends('layouts.app')
@section('title', 'Profil saya')
@section('sub', 'Data kontak dipakai untuk konfirmasi booking dan pengingat servis lewat WhatsApp.')
@section('content')
<div class="card" style="max-width:560px">
  <form method="POST" action="{{ route('pelanggan.profil.simpan') }}">@csrf @method('PUT')
    <div class="field"><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name',$u->name) }}" required>@error('name')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email',$u->email) }}" required>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="phone">Nomor WhatsApp</label><input id="phone" name="phone" value="{{ old('phone',$u->phone) }}" inputmode="tel" required>@error('phone')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label style="font-weight:400"><input type="checkbox" name="wa_optin" value="1" @checked(old('wa_optin',$u->wa_optin))> Saya bersedia menerima pengingat servis lewat WhatsApp</label></div>
    <button class="btn btn-primary">Simpan profil</button>
  </form>
  <p class="small mute" style="margin-top:14px">Kendaraan Anda dikelola di <a href="{{ route('pelanggan.garasi') }}">Garasi digital</a>. Untuk mengganti kata sandi, buka menu <a href="{{ route('akun.password') }}">Ganti password</a>.</p>
</div>
@endsection
