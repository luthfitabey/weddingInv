@extends('layouts.user-dashboard')
@section('title','Editor Undangan')
@section('content')
<div class="editor-header"><div><a href="{{ route('mockup.user.invitations') }}" class="editor-back"><i class="bi bi-arrow-left"></i>Undangan Saya</a><h1>Pernikahan Aditya &amp; Kirana</h1></div><div class="save-state"><i class="bi bi-cloud-check"></i><span id="saveState">Tersimpan</span></div><div class="editor-actions"><a class="btn btn-dashboard-outline" href="{{ route('invitation.public', ['slug' => 'demo-aditya-kirana']) }}" target="_blank" rel="noopener">Preview</a><button class="btn btn-dashboard" data-mockup-action>Publikasikan</button></div></div>
<div class="editor-layout">
    <aside class="editor-tabs" aria-label="Tab editor">
        @foreach(['Data utama','Profil pasangan/pengundang','Foto utama','Detail acara','Lokasi','Cerita perjalanan','Galeri foto','Musik','Susunan acara','RSVP','Ucapan','Amplop digital','Daftar rekening','Pengaturan tampilan','SEO & URL'] as $index => $tab)
            <button class="{{ $index === 0 ? 'active' : '' }}" data-editor-tab="{{ $index }}"><span>{{ $index + 1 }}</span>{{ $tab }}</button>
        @endforeach
    </aside>
    <div class="editor-form-panel">
        <div class="editor-tab-content active" data-editor-content="0"><h2>Data Utama</h2><p>Informasi dasar undangan yang ditampilkan kepada tamu.</p><label>Judul Undangan<input class="form-control" value="Pernikahan Aditya &amp; Kirana"></label><label>Jenis Acara<select class="form-control"><option>Pernikahan</option><option>Lamaran</option><option>Ulang Tahun</option></select></label><label>Tanggal Acara<input class="form-control" type="date" value="2026-12-12"></label><label>Nama Tamu Contoh<input class="form-control" value="Nama Tamu"></label></div>
        @foreach(array_slice(['Profil pasangan/pengundang','Foto utama','Detail acara','Lokasi','Cerita perjalanan','Galeri foto','Musik','Susunan acara','RSVP','Ucapan','Amplop digital','Daftar rekening','Pengaturan tampilan','SEO & URL'],0) as $index => $tab)
            <div class="editor-tab-content" data-editor-content="{{ $index + 1 }}"><h2>{{ $tab }}</h2><p>Pengaturan {{ strtolower($tab) }} dapat diubah pada mockup ini.</p>@if($index===1)<div class="upload-preview"><i class="bi bi-cloud-arrow-up"></i><strong>Unggah atau tarik foto</strong><small>JPG atau PNG · maks. 5 MB</small><input type="file" aria-label="Unggah foto"></div>@elseif($index===12)<label>Warna Utama<input class="form-control form-control-color" type="color" value="#b08d57"></label><label>Font Judul<select class="form-control"><option>Cormorant Garamond</option><option>DM Serif Display</option></select></label>@elseif($index===13)<label>URL Undangan<div class="url-field"><span>elora.id/</span><input class="form-control" value="aditya-kirana"></div></label><label>Judul SEO<input class="form-control" value="Pernikahan Aditya &amp; Kirana"></label>@else<div class="mockup-field-list"><label>Nama atau isi utama<input class="form-control" value="{{ $tab }}"></label><label>Catatan tambahan<textarea class="form-control" rows="4"></textarea></label></div>@endif</div>
        @endforeach
    </div>
    <aside class="editor-preview-panel">
        <div class="preview-toolbar"><div class="device-toggle"><button class="active" data-preview-device="mobile"><i class="bi bi-phone"></i></button><button data-preview-device="desktop"><i class="bi bi-display"></i></button></div><span id="previewScale">360 × 720</span></div>
        <div class="live-preview-frame mobile" id="livePreview"><div class="live-preview-cover"><small>THE WEDDING OF</small><strong>A <em>&amp;</em> K</strong><h2>Aditya &amp; Kirana</h2><p>12 Desember 2026</p><a class="btn-dashboard" href="{{ route('invitation.public', ['slug' => 'demo-aditya-kirana']) }}" target="_blank" rel="noopener">Buka Undangan</a></div></div>
    </aside>
</div>
@push('scripts')
<script>
document.querySelectorAll('[data-editor-tab]').forEach(function(tab){tab.addEventListener('click',function(){document.querySelectorAll('[data-editor-tab]').forEach(t=>t.classList.remove('active'));document.querySelectorAll('[data-editor-content]').forEach(c=>c.classList.remove('active'));tab.classList.add('active');document.querySelector('[data-editor-content="'+tab.dataset.editorTab+'"]').classList.add('active');document.getElementById('saveState').textContent='Menyimpan…';setTimeout(()=>document.getElementById('saveState').textContent='Tersimpan',700);});});
document.querySelectorAll('[data-preview-device]').forEach(function(button){button.addEventListener('click',function(){document.querySelectorAll('[data-preview-device]').forEach(b=>b.classList.remove('active'));button.classList.add('active');document.getElementById('livePreview').className='live-preview-frame '+button.dataset.previewDevice;document.getElementById('previewScale').textContent=button.dataset.previewDevice==='mobile'?'360 × 720':'1280 × 720';});});
</script>
@endpush
@endsection
