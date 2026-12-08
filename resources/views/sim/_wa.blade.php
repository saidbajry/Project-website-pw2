<div class="{{ !empty($bare) ? '' : 'card' }}" id="wa" data-phone="{{ \App\Services\WhatsAppService::normalize($phone) }}">
  <div class="card-h"><h2>Kirim WhatsApp</h2><span class="small mute">Ke {{ $name }} · {{ $phone }}</span></div>
  @if(empty($tpl))<p class="mute small">Belum ada template. Buat di menu <a href="{{ route('sim.template') }}">Template WhatsApp</a>, atau tulis pesan manual di bawah.</p>@endif
  <div class="field"><label for="tpl">Template untuk mobil ini</label>
    <select id="tpl"><option value="">— pilih template, lalu edit bila perlu —</option>@foreach($tpl as $i => $t)<option value="{{ $i }}">{{ $t['title'] }}</option>@endforeach</select></div>
  <form method="POST" action="{{ route('sim.crm.wa') }}">@csrf
    @if(!empty($prospectId))<input type="hidden" name="prospect_id" value="{{ $prospectId }}">@endif
    @if(!empty($customerId))<input type="hidden" name="customer_id" value="{{ $customerId }}">@endif
    <div class="field"><label for="wa-msg">Pesan (bisa diedit)</label><textarea id="wa-msg" name="message" rows="6" required>{{ old('message') }}</textarea></div>
    <div class="actions">
      <button class="btn btn-primary" name="mode" value="api">Kirim via WhatsApp API</button>
      <a class="btn" id="wa-open" target="_blank" rel="noopener" href="#">Buka di WhatsApp</a>
      <button class="btn btn-sm" name="mode" value="manual" title="Catat di riwayat bahwa pesan sudah dikirim lewat WhatsApp Anda sendiri">Catat terkirim manual</button>
    </div>
    <p class="small mute" style="margin-top:10px">&ldquo;Kirim via API&rdquo; memakai konfigurasi WhatsApp di sistem. &ldquo;Buka di WhatsApp&rdquo; membuka chat ke nomor terdaftar dengan teks siap kirim, lalu tekan kirim di aplikasi WhatsApp Anda.</p>
  </form>
  <script>
  (function () {
    var tpl = @json($tpl), sel = document.getElementById('tpl'), msg = document.getElementById('wa-msg'),
        open = document.getElementById('wa-open'), phone = document.getElementById('wa').dataset.phone;
    function link() { open.href = 'https://wa.me/' + phone + '?text=' + encodeURIComponent(msg.value); }
    sel.addEventListener('change', function () { if (sel.value !== '') { msg.value = tpl[sel.value].text; link(); } });
    msg.addEventListener('input', link); link();
  })();
  </script>
</div>
