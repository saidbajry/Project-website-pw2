@extends('layouts.app')
@section('title', 'Template WhatsApp')
@section('sub', 'Teks siap kirim untuk setiap mobil. Variabel otomatis terisi dari data prospek dan mobil.')
@section('actions')
<form method="POST" action="{{ route('sim.template.generate') }}" onsubmit="return confirm('Buat template khusus untuk semua mobil yang belum punya?')">@csrf<button class="btn">Buat template untuk semua mobil</button></form>
@endsection
@section('content')
<div class="detail" style="margin-top:0">
  <div class="card">
    <div class="card-h"><h2>Daftar template</h2>
      <form method="GET" action="{{ route('sim.template') }}" class="inline-form" style="min-width:min(100%,300px)">
        <select name="mobil" aria-label="Filter mobil" onchange="this.form.submit()"><option value="">Semua template</option><option value="umum" @selected($mobil==='umum')>Umum (semua mobil)</option>@foreach($vehicles as $v)<option value="{{ $v->id }}" @selected((string)$mobil===(string)$v->id)>{{ $v->title }}</option>@endforeach</select>
      </form>
    </div>
    <div class="table-wrap"><table><thead><tr><th>Untuk</th><th>Jenis</th><th>Isi</th><th></th></tr></thead><tbody>
    @forelse($templates as $t)<tr>
      <td>{{ $t->vehicle?->title ?? 'Semua mobil' }}</td>
      <td><b>{{ $t->title }}</b><div class="small mute">{{ $purposes[$t->purpose] ?? $t->purpose }}</div></td>
      <td class="small">{{ \Illuminate\Support\Str::limit($t->body, 110) }}</td>
      <td class="right actions-cell"><a class="btn btn-sm" href="{{ route('sim.template', ['edit'=>$t->id, 'mobil'=>$mobil]) }}#form">Ubah</a>
        <form method="POST" action="{{ route('sim.template.hapus',$t) }}" style="display:inline" onsubmit="return confirm('Hapus template ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>
    @empty<tr><td colspan="4" class="mute">Belum ada template.</td></tr>@endforelse</tbody></table></div>
  </div>
  <aside class="card" id="form">
    <h2>{{ $edit ? 'Ubah template' : 'Template baru' }}</h2>
    <form method="POST" action="{{ route('sim.template.simpan') }}">@csrf
      @if($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
      <div class="field"><label for="vehicle_id">Berlaku untuk</label><select id="vehicle_id" name="vehicle_id"><option value="">Semua mobil (umum)</option>@foreach($vehicles as $v)<option value="{{ $v->id }}" @selected(old('vehicle_id',$edit?->vehicle_id)==$v->id)>{{ $v->title }}</option>@endforeach</select></div>
      <div class="field"><label for="purpose">Jenis</label><select id="purpose" name="purpose">@foreach($purposes as $k=>$label)<option value="{{ $k }}" @selected(old('purpose',$edit?->purpose)===$k)>{{ $label }}</option>@endforeach</select></div>
      <div class="field"><label for="title">Judul</label><input id="title" name="title" value="{{ old('title',$edit?->title) }}" required></div>
      <div class="field"><label for="body">Isi pesan</label><textarea id="body" name="body" rows="9" required>{{ old('body',$edit?->body) }}</textarea></div>
      <p class="small mute">Variabel: @foreach(\App\Services\MessageBuilder::VARIABLES as $v)<code>{{ $v }}</code> @endforeach</p>
      <button class="btn btn-primary">{{ $edit ? 'Simpan perubahan' : 'Simpan template' }}</button>
      @if($edit)<a class="btn" href="{{ route('sim.template', ['mobil'=>$mobil]) }}">Batal</a>@endif
    </form>
  </aside>
</div>
@endsection
