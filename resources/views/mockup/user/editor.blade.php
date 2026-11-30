@extends('layouts.user-dashboard')
@section('title','Editor Undangan')
@section('content')
<div class="editor-header"><div><a href="{{ route('invitation.index') }}" class="editor-back"><i class="bi bi-arrow-left"></i>Undangan Saya</a><h1>{{ $invitation->title }}</h1></div><div class="save-state"><i class="bi bi-cloud-check"></i><span id="saveState">Tersimpan</span></div><div class="editor-actions"><button class="btn btn-dashboard-outline" id="saveInvitation" type="button">Simpan</button>@if($invitation->status->value === 'published')<a class="btn btn-dashboard-outline" id="previewInvitation" data-url-template="{{ route('invitation.public', ['slug' => '__slug__']) }}" href="{{ route('invitation.public', ['slug' => $invitation->slug]) }}" target="_blank" rel="noopener">Preview</a><form method="POST" action="{{ route('invitation.unpublish', $invitation) }}">@csrf<button class="btn btn-dashboard-outline" type="submit">Jadikan Draf</button></form>@else<form method="POST" action="{{ route('invitation.publish', $invitation) }}">@csrf<button class="btn btn-dashboard" type="submit">Publikasikan</button></form>@endif</div></div>
<div class="editor-layout">
    <aside class="editor-tabs" aria-label="Tab editor">
        @foreach(['Data utama','Profil pasangan/pengundang','Foto utama','Detail acara','Lokasi','Cerita perjalanan','Galeri foto','Musik','Susunan acara','RSVP','Ucapan','Amplop digital','Daftar rekening','Pengaturan tampilan','SEO & URL'] as $index => $tab)
            <button class="{{ $index === 0 ? 'active' : '' }}" data-editor-tab="{{ $index }}"><span>{{ $index + 1 }}</span>{{ $tab }}</button>
        @endforeach
    </aside>
    <div class="editor-form-panel">
        <form id="editorMainForm" data-editor-form data-tab="data-utama" data-save-url="{{ route('invitation.tab.save', [$invitation, 'data-utama']) }}">
            @csrf
            <div class="editor-tab-content active" data-editor-content="0">
                <h2>Data Utama</h2><p>Informasi dasar yang akan ditampilkan pada undangan.</p>
                <label>Judul Undangan<input class="form-control" name="title" value="{{ $invitation->title }}" required maxlength="150"></label>
                <label>Slug URL<input class="form-control" name="slug" value="{{ $invitation->slug }}" required maxlength="150" pattern="[a-z0-9]+(?:-[a-z0-9]+)*"></label>
                <label>Jenis Acara<input class="form-control" name="event_type" value="{{ $invitation->event_type }}" required maxlength="50"></label>
                <label>Nama Tamu Contoh<input class="form-control" name="guest_name" value="{{ $invitation->guest_name }}" required maxlength="150"></label>
            </div>
        </form>
        @foreach(array_slice(['Profil pasangan/pengundang','Foto utama','Detail acara','Lokasi','Cerita perjalanan','Galeri foto','Musik','Susunan acara','RSVP','Ucapan','Amplop digital','Daftar rekening','Pengaturan tampilan','SEO & URL'],0) as $index => $tab)
            <div class="editor-tab-content" data-editor-content="{{ $index + 1 }}">
                <h2>{{ $tab }}</h2>
                @if($index === 3)
                    <p>Detail lokasi acara yang dipublikasikan bersama undangan.</p>
                    <form data-editor-form data-tab="lokasi" data-save-url="{{ route('invitation.tab.save', [$invitation, 'lokasi']) }}">
                        @csrf
                        <label>Jenis acara<input class="form-control" name="type" value="{{ $invitation->events->first()?->type ?? 'Akad' }}" maxlength="50"></label>
                        <label>Nama acara<input class="form-control" name="name" value="{{ $invitation->events->first()?->name ?? '' }}" required maxlength="150"></label>
                        <label>Tanggal dan waktu<input class="form-control" type="datetime-local" name="starts_at" value="{{ $invitation->events->first()?->starts_at?->format('Y-m-d\TH:i') }}"></label>
                        <label>Nama tempat<input class="form-control" name="venue_name" value="{{ $invitation->events->first()?->venue_name ?? '' }}" maxlength="150"></label>
                        <label>Alamat<textarea class="form-control" name="address" rows="3" maxlength="500">{{ $invitation->events->first()?->address ?? '' }}</textarea></label>
                        <label>URL peta<input class="form-control" name="maps_url" type="url" value="{{ $invitation->events->first()?->maps_url ?? '' }}" maxlength="500"></label>
                    </form>
                @else
                    <p>Tab ini masih berupa mockup dan belum tersambung ke penyimpanan.</p>
                    @if($index === 1)
                        <div class="upload-preview"><i class="bi bi-cloud-arrow-up"></i><strong>Unggah atau tarik foto</strong><small>Upload foto belum tersedia.</small><input type="file" aria-label="Unggah foto" disabled></div>
                    @elseif($index === 12)
                        <label>Warna Utama<input class="form-control form-control-color" type="color" value="#b08d57" disabled></label>
                        <label>Font Judul<select class="form-control" disabled><option>Cormorant Garamond</option><option>DM Serif Display</option></select></label>
                    @elseif($index === 13)
                        <label>URL Undangan<div class="url-field"><span>elora.id/</span><input class="form-control" value="{{ $invitation->slug }}" disabled></div></label>
                        <label>Judul SEO<input class="form-control" value="{{ $invitation->title }}" disabled></label>
                    @else
                        <div class="mockup-field-list"><label>Nama atau isi utama<input class="form-control" value="{{ $tab }}" disabled></label><label>Catatan tambahan<textarea class="form-control" rows="4" disabled></textarea></label></div>
                    @endif
                @endif
            </div>
        @endforeach
    </div>
    <aside class="editor-preview-panel">
        <div class="preview-toolbar"><div class="device-toggle"><button class="active" data-preview-device="mobile"><i class="bi bi-phone"></i></button><button data-preview-device="desktop"><i class="bi bi-display"></i></button></div><span id="previewScale">360 × 720</span></div>
        <div class="live-preview-frame mobile" id="livePreview"><div class="live-preview-cover"><small>THE WEDDING OF</small><strong>A <em>&amp;</em> K</strong><h2>Aditya &amp; Kirana</h2><p>12 Desember 2026</p><a class="btn-dashboard" href="{{ route('invitation.public', ['slug' => 'demo-aditya-kirana']) }}" target="_blank" rel="noopener">Buka Undangan</a></div></div>
    </aside>
</div>
@push('scripts')
<script>
document.querySelectorAll('[data-editor-tab]').forEach(function(tab){tab.addEventListener('click',function(){document.querySelectorAll('[data-editor-tab]').forEach(t=>t.classList.remove('active'));document.querySelectorAll('[data-editor-content]').forEach(c=>c.classList.remove('active'));tab.classList.add('active');document.querySelector('[data-editor-content="'+tab.dataset.editorTab+'"]').classList.add('active');});});
document.querySelectorAll('[data-preview-device]').forEach(function(button){button.addEventListener('click',function(){document.querySelectorAll('[data-preview-device]').forEach(b=>b.classList.remove('active'));button.classList.add('active');document.getElementById('livePreview').className='live-preview-frame '+button.dataset.previewDevice;document.getElementById('previewScale').textContent=button.dataset.previewDevice==='mobile'?'360 × 720':'1280 × 720';});});
const saveButton=document.getElementById('saveInvitation');
const saveState=document.getElementById('saveState');
document.querySelectorAll('[data-editor-form]').forEach(form=>form.addEventListener('input',function(){saveState.textContent='Belum disimpan';}));
saveButton.addEventListener('click',async function(){
    const activeTab=document.querySelector('[data-editor-content].active');
    const editorForm=activeTab.querySelector('[data-editor-form]');
    if(!editorForm){saveState.textContent='Tab ini belum terhubung ke penyimpanan.';return;}
    saveButton.disabled=true;
    saveState.textContent='Menyimpan…';
    const formData=new FormData(editorForm);
    let data=Object.fromEntries([...formData.entries()].filter(([key])=>key!=='_token'));
    if(editorForm.dataset.tab==='lokasi'){data={events:[{type:data.type,name:data.name,starts_at:data.starts_at||null,venue_name:data.venue_name||null,address:data.address||null,maps_url:data.maps_url||null}]};}
    try{
        const response=await fetch(editorForm.dataset.saveUrl,{method:'PUT',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':formData.get('_token')},body:JSON.stringify(data)});
        const result=await response.json();
        if(!response.ok){throw new Error(Object.values(result.errors||{}).flat()[0]||'Perubahan gagal disimpan.');}
        saveState.textContent=result.status||'Tersimpan';
        if(data.title){document.querySelector('.editor-header h1').textContent=data.title;}
        const preview=document.getElementById('previewInvitation');
        if(preview&&data.slug){preview.href=preview.dataset.urlTemplate.replace('__slug__',encodeURIComponent(data.slug));}
    }catch(error){
        saveState.textContent=error instanceof Error?error.message:'Perubahan gagal disimpan.';
    }finally{
        saveButton.disabled=false;
    }
});
</script>
@endpush
@endsection
