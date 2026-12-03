@php($guestName = $invitation['guest_name'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $invitation['seo']['title'] }}</title>
    <meta name="description" content="{{ $invitation['seo']['description'] }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=DM+Serif+Display&family=Inter:wght@400;500;600&family=Lato:wght@400;700&family=Montserrat:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/invitation.css') }}" rel="stylesheet">
</head>
<body class="invitation-body {{ $templateClass }} cover-layout-{{ \Illuminate\Support\Str::slug($invitation['theme']['cover_layout'] ?? 'centered') }} @if($invitation['preview_mode'])invitation-preview @endif @if(!($invitation['theme']['decorations'] ?? true))decorations-disabled @endif" style="--theme-primary: {{ $invitation['theme']['primary'] }}; --theme-secondary: {{ $invitation['theme']['secondary'] }}; --theme-accent: {{ $invitation['theme']['accent'] ?? $invitation['theme']['primary'] }}; --font-heading: '{{ $invitation['theme']['font_heading'] }}'; --font-body: '{{ $invitation['theme']['font_body'] }}';">
<div class="invitation-cover" id="cover">
    @if($invitation['cover_image'])
        <img class="invitation-cover-image" src="{{ $invitation['cover_image'] }}" alt="" fetchpriority="high">
    @endif
    <div class="cover-inner">
        <div class="cover-ornament"></div>
        <p class="cover-kicker">{{ $invitation['event_type'] }}</p>
        <h1>
            @foreach($invitation['couple'] as $couple)
                @if(!$loop->first)<span>&amp;</span>@endif
                {{ $couple['nickname'] }}
            @endforeach
        </h1>
        <p class="cover-date">{{ $invitation['events'][0]['starts_at'] ?? 'Tanggal dan waktu akan diumumkan' }}</p>
        <div class="guest-card">
            <small>Kepada Yth.</small>
            <strong>{{ $guestName }}</strong>
        </div>
        <button class="open-invitation" type="button" id="openInvitation" aria-label="Buka undangan">
            <i class="bi bi-envelope-open"></i><span>Buka Undangan</span>
        </button>
    </div>
</div>

<main class="invitation-main" id="invitationMain" aria-hidden="{{ $invitation['preview_mode'] ? 'false' : 'true' }}">
    <section class="invitation-section invitation-cover-page" aria-labelledby="invitationCoverTitle">
        @if($invitation['cover_image'])
            <img class="invitation-cover-page-image" src="{{ $invitation['cover_image'] }}" alt="" loading="lazy" decoding="async">
        @endif
        <div class="invitation-cover-page-content">
            <p class="section-kicker">{{ $invitation['event_type'] }}</p>
            <h2 id="invitationCoverTitle">
                @foreach($invitation['couple'] as $couple)
                    @if(!$loop->first)<span>&amp;</span>@endif
                    {{ $couple['nickname'] }}
                @endforeach
            </h2>
            <p class="cover-page-date">{{ $invitation['events'][0]['starts_at'] ?? 'Tanggal dan waktu akan diumumkan' }}</p>
            @if(!empty($invitation['events'][0]['starts_at_iso']))
                <p class="section-kicker">Menuju hari bahagia</p>
                <div class="countdown-grid cover-countdown-grid" id="countdown" data-countdown="{{ $invitation['events'][0]['starts_at_iso'] }}" data-visual-countdown @if(!($invitation['sections']['countdown'] ?? true))hidden @endif>
                    @foreach(['hari' => 'Hari', 'jam' => 'Jam', 'menit' => 'Menit', 'detik' => 'Detik'] as $unit => $label)
                        <div><strong data-unit="{{ $unit }}">00</strong><span>{{ $label }}</span></div>
                    @endforeach
                </div>
            @endif
            <div class="guest-card cover-page-guest">
                <small>Kepada Yth.</small>
                <strong>{{ $guestName }}</strong>
            </div>
            <a class="outline-action" href="#invitationIntro">Lihat Isi Undangan <i class="bi bi-arrow-down"></i></a>
        </div>
    </section>

    @if(!empty($invitation['quote']['quote']))
    <section class="invitation-section quote-section" data-visual-section="quote" @if(!($invitation['sections']['quote'] ?? true))hidden @endif>
        <blockquote>{{ $invitation['quote']['quote'] }}</blockquote>
        @if(!empty($invitation['quote']['quote_author']))<p>{{ $invitation['quote']['quote_author'] }}</p>@endif
    </section>
    @endif

    <section class="invitation-section invitation-intro" id="invitationIntro">
        <div class="section-ornament"></div>
        <p class="section-kicker">Dengan penuh sukacita</p>
        <h2>{{ $invitation['details']['intro_title'] ?? 'Kami Mengundang Anda' }}</h2>
        <p class="intro-copy">{{ ($invitation['details']['message_opening'] ?? null) ?: 'Merayakan cinta dan perjalanan baru kami bersama keluarga serta orang-orang terkasih.' }}</p>
    </section>
    <section class="invitation-section couple-section">
        <div class="couple-grid">
            @foreach($invitation['couple'] as $index => $couple)
                <article class="couple-card">
                    <div class="couple-photo">
                        @if(!empty($couple['photo']))
                            <img src="{{ $couple['photo'] }}" alt="{{ $couple['name'] }}" loading="lazy" decoding="async">
                        @else
                            <span>{{ strtoupper(substr($couple['nickname'], 0, 1)) }}</span>
                        @endif
                    </div>
                    <p class="couple-role">{{ $index === 0 ? 'Mempelai Pria' : 'Mempelai Wanita' }}</p>
                    <h3>{{ $couple['name'] }}</h3>
                    <p>{{ $couple['parents'] }}</p>
                    @if(!empty($couple['instagram']))
                        <p><i class="bi bi-instagram"></i> {{ $couple['instagram'] }}</p>
                    @endif
                </article>
                @if($loop->first)<div class="couple-divider">&amp;</div>@endif
            @endforeach
        </div>
    </section>

    @if(!count($invitation['events']) && (!empty($invitation['location']['location_name']) || !empty($invitation['location']['address'])))
    <section class="invitation-section location-section">
        <p class="section-kicker">Lokasi Acara</p>
        <h2>{{ ($invitation['location']['location_name'] ?? null) ?: 'Lokasi acara' }}</h2>
        @if(!empty($invitation['location']['address']))<p>{{ $invitation['location']['address'] }}</p>@endif
        @if(!empty($invitation['location']['maps_url']))
            <a class="outline-action" href="{{ $invitation['location']['maps_url'] }}" target="_blank" rel="noopener noreferrer">Lihat Peta</a>
        @endif
    </section>
    @endif

    @if(count($invitation['events']))
    <section class="invitation-section event-section" data-visual-section="events" @if(!($invitation['sections']['events'] ?? true))hidden @endif>
        <p class="section-kicker">Acara Pernikahan</p>
        <h2>{{ $invitation['details']['schedule_title'] ?? 'Rangkaian Acara' }}</h2>
        @if(!empty($invitation['details']['additional_information']))
            <p class="section-intro">{{ $invitation['details']['additional_information'] }}</p>
        @endif
        <div class="event-grid">
            @foreach($invitation['events'] as $event)
                <article class="event-card">
                    <span>{{ $event['type'] }}</span>
                    <h3>{{ $event['name'] }}</h3>
                    <p><i class="bi bi-calendar3"></i>{{ $event['starts_at'] }}</p>
                    <p><i class="bi bi-geo-alt"></i><strong>{{ $event['venue_name'] }}</strong><br>{{ $event['address'] }}</p>
                    @if(!empty($event['maps_url']) && $event['maps_url'] !== '#')
                        <a class="outline-action" href="{{ $event['maps_url'] }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-map"></i>Lihat Peta</a>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
    @endif

    @if(!empty($invitation['streaming']['streaming_url']))
    <section class="invitation-section streaming-section" data-visual-section="streaming" @if(!($invitation['sections']['streaming'] ?? true))hidden @endif>
        <p class="section-kicker">Saksikan Secara Langsung</p>
        <a class="outline-action" href="{{ $invitation['streaming']['streaming_url'] }}" target="_blank" rel="noopener noreferrer">{{ ($invitation['streaming']['streaming_label'] ?? null) ?: 'Buka Live Streaming' }}</a>
    </section>
    @endif

    <section class="invitation-section story-section" data-visual-section="stories" @if(!($invitation['sections']['stories'] ?? true))hidden @endif>
        <p class="section-kicker">Perjalanan Kami</p>
        <h2>Cerita Cinta</h2>
        <div class="story-grid">
            @foreach($invitation['stories'] as $story)
                <article>
                    <div class="story-image">
                        @if(!empty($story['image']))
                            <img src="{{ $story['image'] }}" alt="{{ $story['title'] }}" loading="lazy" decoding="async">
                        @else
                            <span>{{ substr((string) ($story['date_label'] ?? ''), 0, 4) }}</span>
                        @endif
                    </div>
                    <small>{{ $story['date_label'] }}</small>
                    <h3>{{ $story['title'] }}</h3>
                    <p>{{ $story['body'] }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section class="invitation-section gallery-section" data-visual-section="gallery" @if(!($invitation['sections']['gallery'] ?? true))hidden @endif>
        <p class="section-kicker">Galeri</p>
        <h2>Momen Terindah</h2>
        <div class="gallery-grid">
            @foreach($invitation['gallery'] as $photo)
                <figure><img src="{{ $photo['path'] }}" alt="{{ $photo['caption'] }}" loading="lazy" decoding="async"><figcaption>{{ $photo['caption'] }}</figcaption></figure>
            @endforeach
        </div>
    </section>

    @if(($invitation['sections']['music'] ?? true) && !empty($invitation['music']['youtube_embed_url']))
    <section class="invitation-section music-section" data-visual-section="music" @if(!($invitation['sections']['music'] ?? true))hidden @endif>
        <p class="section-kicker">Musik dari YouTube</p>
        @if(!empty($invitation['music']['title']))<h2>{{ $invitation['music']['title'] }}</h2>@endif
        <iframe class="youtube-music-player" src="{{ $invitation['music']['youtube_embed_url'] }}" data-autoplay="{{ $invitation['music']['autoplay'] ? 'true' : 'false' }}" title="Pemutar musik YouTube" loading="eager" referrerpolicy="strict-origin-when-cross-origin" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
        <p class="music-playback-note">Pemutar akan mencoba mulai setelah tamu membuka undangan. Jika browser memblokir putar otomatis, tekan tombol Putar pada pemutar.</p>
    </section>
    @endif

    @if($invitation['rsvp_enabled'])
    <section class="invitation-section rsvp-section">
        <p class="section-kicker">Konfirmasi Kehadiran</p>
        <h2>RSVP</h2>
        @if($invitation['guest_token'])
            @if(session('rsvp_success'))<p role="status">{{ session('rsvp_success') }}</p>@endif
            <form class="rsvp-form" method="POST" action="{{ route('invitation.rsvp', ['slug' => $invitation['slug']]) }}">
                @csrf
                <input type="hidden" name="guest_token" value="{{ $invitation['guest_token'] }}">
                <div><label for="rsvpName">Nama</label><input id="rsvpName" name="rsvp_name" value="{{ old('rsvp_name', $invitation['guest_rsvp']['name']) }}" required maxlength="255">@error('rsvp_name')<small>{{ $message }}</small>@enderror</div>
                <fieldset><legend>Apakah Anda hadir?</legend>
                    <label><input type="radio" name="rsvp_status" value="attending" @checked(old('rsvp_status', $invitation['guest_rsvp']['status']) === 'attending') required> Ya, hadir</label>
                    <label><input type="radio" name="rsvp_status" value="not_attending" @checked(old('rsvp_status', $invitation['guest_rsvp']['status']) === 'not_attending')> Tidak hadir</label>
                    @if($invitation['rsvp_maybe_enabled'])<label><input type="radio" name="rsvp_status" value="maybe" @checked(old('rsvp_status', $invitation['guest_rsvp']['status']) === 'maybe')> Masih ragu</label>@endif
                </fieldset>
                @error('rsvp_status')<small>{{ $message }}</small>@enderror
                <div><label for="rsvpGuest">Jumlah yang hadir</label><input id="rsvpGuest" name="attendee_count" type="number" min="0" max="20" value="{{ old('attendee_count', $invitation['guest_rsvp']['attendee_count']) }}">@error('attendee_count')<small>{{ $message }}</small>@enderror</div>
                <div><label for="rsvpMessage">Pesan (opsional)</label><textarea id="rsvpMessage" name="rsvp_message" maxlength="1000">{{ old('rsvp_message', $invitation['guest_rsvp']['message']) }}</textarea>@error('rsvp_message')<small>{{ $message }}</small>@enderror</div>
                <button type="submit">Kirim Konfirmasi</button>
            </form>
        @else
            <p>Gunakan tautan undangan personal untuk mengirim konfirmasi kehadiran.</p>
        @endif
    </section>
    @endif

    @if($invitation['wishes_enabled'])
    <section class="invitation-section wishes-section">
        <p class="section-kicker">Ucapan &amp; Doa</p>
        <h2>Berikan Ucapan</h2>
        @if($invitation['wishes_intro'])<p>{{ $invitation['wishes_intro'] }}</p>@endif
        @if(session('wish_success'))<p role="status">{{ session('wish_success') }}</p>@endif
        <form class="wish-form" method="POST" action="{{ route('invitation.wishes', ['slug' => $invitation['slug']]) }}">
            @csrf
            @if($invitation['guest_token'])<input type="hidden" name="guest_token" value="{{ $invitation['guest_token'] }}">@endif
            <input name="sender_name" value="{{ old('sender_name', $guestName) }}" placeholder="Nama Anda" aria-label="Nama Anda" required maxlength="255">
            @error('sender_name')<small>{{ $message }}</small>@enderror
            <textarea name="message" placeholder="Tulis ucapan dan doa..." aria-label="Ucapan dan doa" required maxlength="1500">{{ old('message') }}</textarea>
            @error('message')<small>{{ $message }}</small>@enderror
            <button type="submit">Kirim Ucapan</button>
        </form>
        <div class="wish-list">
            @foreach($invitation['wishes'] as $wish)
                <article><strong>{{ $wish['name'] }}</strong><small>{{ $wish['created_at'] }}</small><p>{{ $wish['message'] }}</p></article>
            @endforeach
        </div>
    </section>
    @endif

    @if($invitation['gift_enabled'] && count($invitation['gift_accounts']))
    <section class="invitation-section gift-section">
        <p class="section-kicker">Amplop Digital</p>
        <h2>Kirim Kado</h2>
        <div class="gift-grid">
            @foreach($invitation['gift_accounts'] as $account)
                <article>
                    <span>{{ $account['provider_name'] }}</span>
                    <strong>{{ $account['account_number'] }}</strong>
                    <small>a.n. {{ $account['account_name'] }}</small>
                    @if($account['type'] === 'qris' && $account['qris_path'])<img class="qris-image" src="{{ $account['qris_path'] }}" alt="QRIS {{ $account['provider_name'] }}" loading="lazy" decoding="async">@endif
                    @if($account['account_number'] !== '-')<button type="button" class="copy-account" data-copy="{{ $account['account_number'] }}">Salin Nomor</button>@endif
                </article>
            @endforeach
        </div>
    </section>
    @endif

    <section class="invitation-section closing-section">
        <p>{{ ($invitation['details']['message_closing'] ?? null) ?: 'Merupakan kehormatan dan kebahagiaan bagi kami apabila Anda berkenan hadir.' }}</p>
        <h2>
            @foreach($invitation['couple'] as $couple)
                @if(!$loop->first)&amp; @endif{{ $couple['nickname'] }}
            @endforeach
        </h2>
    </section>
</main>

@if(($invitation['sections']['music'] ?? true) && !empty($invitation['music']['path']))
<audio id="backgroundAudio" preload="none" data-autoplay="{{ $invitation['music']['autoplay'] ? 'true' : 'false' }}" aria-hidden="true" tabindex="-1">
    <source src="{{ $invitation['music']['path'] }}">
</audio>
<button class="music-toggle" type="button" id="musicToggle" aria-label="Nyalakan musik"><i class="bi bi-music-note-beamed"></i></button>
@endif

<script>
const backgroundAudio = document.getElementById('backgroundAudio');
const youtubeMusicPlayer = document.querySelector('.youtube-music-player');
const musicToggle = document.getElementById('musicToggle');
const visualSections = @json($invitation['theme']['sections'] ?? []);
const visualSectionOrder = @json($invitation['theme']['section_order'] ?? []);

Object.entries(visualSections).forEach(([key, enabled]) => {
    const section = document.querySelector(`[data-visual-section="${key}"]`);
    if (section) section.hidden = !enabled;
    if (key === 'countdown') {
        const countdownSection = document.querySelector('[data-visual-countdown]');
        if (countdownSection) countdownSection.hidden = !enabled;
    }
});

const orderedSections = visualSectionOrder
    .map((key) => document.querySelector(`[data-visual-section="${key}"]`))
    .filter(Boolean);
const originalSlots = [...orderedSections].sort((first, second) => (
    first.compareDocumentPosition(second) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1
));
const sectionAnchors = originalSlots.map((section) => {
    const anchor = document.createComment('visual section order');
    section.replaceWith(anchor);
    return anchor;
});
orderedSections.forEach((section, index) => {
    if (sectionAnchors[index]) sectionAnchors[index].replaceWith(section);
});

function startInvitationMusic() {
    if (backgroundAudio && backgroundAudio.dataset.autoplay === 'true') {
        backgroundAudio.play().then(() => {
            if (musicToggle) {
                musicToggle.classList.add('active');
                musicToggle.setAttribute('aria-label', 'Matikan musik');
            }
        }).catch(() => {
            if (musicToggle) musicToggle.setAttribute('aria-label', 'Gunakan kontrol musik untuk memulai');
        });
    }

    if (youtubeMusicPlayer && youtubeMusicPlayer.dataset.autoplay === 'true') {
        const playerUrl = new URL(youtubeMusicPlayer.src);
        playerUrl.searchParams.set('autoplay', '1');
        youtubeMusicPlayer.src = playerUrl.toString();
        youtubeMusicPlayer.dataset.autoplay = 'started';
    }
}

document.getElementById('openInvitation').addEventListener('click', function () {
    startInvitationMusic();
    document.getElementById('cover').classList.add('is-open');
    document.getElementById('invitationMain').setAttribute('aria-hidden', 'false');
    setTimeout(function () { document.getElementById('cover').style.display = 'none'; window.scrollTo({ top: 0, behavior: 'smooth' }); }, 650);
});
if (backgroundAudio && musicToggle) musicToggle.addEventListener('click', function () {
    if (backgroundAudio.paused) {
        backgroundAudio.play().then(() => {
            this.classList.add('active');
            this.setAttribute('aria-label', 'Matikan musik');
        }).catch(() => {
            this.setAttribute('aria-label', 'Gunakan kontrol musik untuk memulai');
        });
    } else {
        backgroundAudio.pause();
        this.classList.remove('active');
        this.setAttribute('aria-label', 'Nyalakan musik');
    }
});
document.querySelectorAll('.copy-account').forEach(function(button) {
    button.addEventListener('click', function () {
        if (!navigator.clipboard) {
            button.textContent = 'Salin nomor secara manual';
            return;
        }
        navigator.clipboard.writeText(button.dataset.copy).then(() => {
            button.textContent = 'Tersalin';
        }).catch(() => {
            button.textContent = 'Salin nomor secara manual';
        });
    });
});
const countdown = document.getElementById('countdown');
const target = countdown ? new Date(countdown.dataset.countdown) : null;
if (target && Number.isFinite(target.getTime())) setInterval(function () {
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
else if (countdown) countdown.hidden = true;
</script>
</body>
</html>
