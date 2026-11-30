@php
$guestName = request('to', $invitation['guest_name']);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $invitation['seo']['title'] }}</title>
    <meta name="description" content="{{ $invitation['seo']['description'] }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600&family=DM+Serif+Display&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/invitation.css') }}" rel="stylesheet">
</head>
<body class="invitation-body {{ $templateClass }}" style="--theme-primary: {{ $invitation['theme']['primary'] }}; --theme-secondary: {{ $invitation['theme']['secondary'] }};">
<div class="invitation-cover" id="cover">
    <div class="cover-inner">
        <div class="cover-ornament"></div>
        <p class="cover-kicker">The Wedding Celebration</p>
        <h1>
            @foreach($invitation['couple'] as $couple)
                @if(!$loop->first)<span>&amp;</span>@endif
                {{ $couple['nickname'] }}
            @endforeach
        </h1>
        <p class="cover-date">{{ $invitation['events'][0]['starts_at'] }}</p>
        <div class="guest-card">
            <small>Kepada Yth.</small>
            <strong>{{ $guestName }}</strong>
        </div>
        <button class="open-invitation" type="button" id="openInvitation" aria-label="Buka undangan">
            <i class="bi bi-envelope-open"></i><span>Buka Undangan</span>
        </button>
    </div>
</div>

<main class="invitation-main" id="invitationMain" aria-hidden="true">
    <section class="invitation-section invitation-intro">
        <div class="section-ornament"></div>
        <p class="section-kicker">Dengan penuh sukacita</p>
        <h2>Kami Mengundang Anda</h2>
        <p class="intro-copy">Merayakan cinta dan perjalanan baru kami bersama keluarga serta orang-orang terkasih.</p>
    </section>

    <section class="invitation-section couple-section">
        <div class="couple-grid">
            @foreach($invitation['couple'] as $index => $couple)
                <article class="couple-card">
                    <div class="couple-photo"><span>{{ strtoupper(substr($couple['nickname'], 0, 1)) }}</span></div>
                    <p class="couple-role">{{ $index === 0 ? 'Mempelai Pria' : 'Mempelai Wanita' }}</p>
                    <h3>{{ $couple['name'] }}</h3>
                    <p>{{ $couple['parents'] }}</p>
                    <a href="#" aria-label="Instagram {{ $couple['nickname'] }}"><i class="bi bi-instagram"></i> {{ $couple['instagram'] }}</a>
                </article>
                @if($loop->first)<div class="couple-divider">&amp;</div>@endif
            @endforeach
        </div>
    </section>

    <section class="invitation-section countdown-section">
        <p class="section-kicker">Menuju hari bahagia</p>
        <h2>Hitung Mundur</h2>
        <div class="countdown-grid" id="countdown">
            @foreach(['Hari','Jam','Menit','Detik'] as $label)
                <div><strong data-unit="{{ strtolower($label) }}">00</strong><span>{{ $label }}</span></div>
            @endforeach
        </div>
    </section>

    <section class="invitation-section event-section">
        <p class="section-kicker">Acara Pernikahan</p>
        <h2>Rangkaian Acara</h2>
        <div class="event-grid">
            @foreach($invitation['events'] as $event)
                <article class="event-card">
                    <span>{{ $event['type'] }}</span>
                    <h3>{{ $event['name'] }}</h3>
                    <p><i class="bi bi-calendar3"></i>{{ $event['starts_at'] }}</p>
                    <p><i class="bi bi-geo-alt"></i><strong>{{ $event['venue_name'] }}</strong><br>{{ $event['address'] }}</p>
                    <a class="outline-action" href="{{ $event['maps_url'] }}" target="_blank" rel="noopener"><i class="bi bi-map"></i>Lihat Peta</a>
                </article>
            @endforeach
        </div>
    </section>

    <section class="invitation-section story-section">
        <p class="section-kicker">Perjalanan Kami</p>
        <h2>Cerita Cinta</h2>
        <div class="story-grid">
            @foreach($invitation['stories'] as $story)
                <article>
                    <div class="story-image"><span>{{ substr($story['date_label'], 0, 4) }}</span></div>
                    <small>{{ $story['date_label'] }}</small>
                    <h3>{{ $story['title'] }}</h3>
                    <p>{{ $story['body'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="invitation-section gallery-section">
        <p class="section-kicker">Galeri</p>
        <h2>Momen Terindah</h2>
        <div class="gallery-grid">
            @foreach($invitation['gallery'] as $photo)
                <figure><div><i class="bi bi-image"></i></div><figcaption>{{ $photo['caption'] }}</figcaption></figure>
            @endforeach
        </div>
    </section>

    @if($invitation['rsvp_enabled'])
    <section class="invitation-section rsvp-section">
        <p class="section-kicker">Konfirmasi Kehadiran</p>
        <h2>RSVP</h2>
        <form class="rsvp-form" onsubmit="event.preventDefault(); alert('Mockup: RSVP belum terhubung');">
            <div><label for="rsvpName">Nama</label><input id="rsvpName" name="name" value="{{ $guestName }}" required></div>
            <fieldset><legend>Apakah Anda hadir?</legend><label><input type="radio" name="attendance" value="yes" checked> Ya, hadir</label><label><input type="radio" name="attendance" value="no"> Tidak hadir</label></fieldset>
            <div><label for="rsvpGuest">Jumlah Tamu</label><select id="rsvpGuest"><option>1 orang</option><option>2 orang</option></select></div>
            <button type="submit">Kirim Konfirmasi</button>
        </form>
    </section>
    @endif

    <section class="invitation-section wishes-section">
        <p class="section-kicker">Ucapan &amp; Doa</p>
        <h2>Berikan Ucapan</h2>
        <form class="wish-form" onsubmit="event.preventDefault(); alert('Mockup: ucapan belum terhubung');">
            <input name="name" placeholder="Nama Anda" aria-label="Nama Anda" required>
            <textarea name="message" placeholder="Tulis ucapan dan doa..." aria-label="Ucapan dan doa" required></textarea>
            <button type="submit">Kirim Ucapan</button>
        </form>
        <div class="wish-list">
            @foreach($invitation['wishes'] as $wish)
                <article><strong>{{ $wish['name'] }}</strong><small>{{ $wish['created_at'] }}</small><p>{{ $wish['message'] }}</p></article>
            @endforeach
        </div>
    </section>

    <section class="invitation-section gift-section">
        <p class="section-kicker">Amplop Digital</p>
        <h2>Kirim Kado</h2>
        <div class="gift-grid">
            @foreach($invitation['gift_accounts'] as $account)
                <article>
                    <span>{{ $account['provider_name'] }}</span>
                    <strong>{{ $account['account_number'] }}</strong>
                    <small>a.n. {{ $account['account_name'] }}</small>
                    @if($account['type'] === 'qris')<div class="qris-placeholder">QRIS</div>@endif
                    @if($account['account_number'] !== '-')<button type="button" class="copy-account" data-copy="{{ $account['account_number'] }}">Salin Nomor</button>@endif
                </article>
            @endforeach
        </div>
    </section>

    <section class="invitation-section closing-section">
        <p>Merupakan kehormatan dan kebahagiaan bagi kami apabila Anda berkenan hadir.</p>
        <h2>
            @foreach($invitation['couple'] as $couple)
                @if(!$loop->first)&amp; @endif{{ $couple['nickname'] }}
            @endforeach
        </h2>
    </section>
</main>

<button class="music-toggle" type="button" id="musicToggle" aria-label="Nyalakan musik"><i class="bi bi-music-note-beamed"></i></button>

<script>
document.getElementById('openInvitation').addEventListener('click', function () {
    document.getElementById('cover').classList.add('is-open');
    document.getElementById('invitationMain').setAttribute('aria-hidden', 'false');
    setTimeout(function () { document.getElementById('cover').style.display = 'none'; window.scrollTo({ top: 0, behavior: 'smooth' }); }, 650);
});
document.getElementById('musicToggle').addEventListener('click', function () {
    this.classList.toggle('active');
    this.setAttribute('aria-label', this.classList.contains('active') ? 'Matikan musik' : 'Nyalakan musik');
});
document.querySelectorAll('.copy-account').forEach(function(button) {
    button.addEventListener('click', function () {
        navigator.clipboard?.writeText(button.dataset.copy);
        button.textContent = 'Tersalin';
    });
});
const target = new Date('2026-12-12T08:00:00+07:00');
setInterval(function () {
    const remaining = Math.max(0, target - new Date());
    const units = {
        hari: Math.floor(remaining / 86400000),
        jam: Math.floor((remaining / 3600000) % 24),
        menit: Math.floor((remaining / 60000) % 60),
        detik: Math.floor((remaining / 1000) % 60)
    };
    Object.entries(units).forEach(function(entry) {
        const node = document.querySelector('[data-unit="' + entry[0] + '"]');
        if (node) node.textContent = String(entry[1]).padStart(2, '0');
    });
}, 1000);
</script>
</body>
</html>
