@php
    $registeredCustomersCount = (int) ($registeredCustomersCount ?? 0);
    $availableTemplatesCount = (int) ($availableTemplatesCount ?? 0);
    $hasMeaningfulStats = $registeredCustomersCount > 0 || $availableTemplatesCount > 0;
@endphp

@if($hasMeaningfulStats)
    <section class="public-section" id="statistics">
        <div class="container">
            <div class="section-heading-row" data-reveal>
                <x-page-header eyebrow="Elea dalam Angka" title="Platform yang terus bertumbuh." subtitle="Jumlah pelanggan dan template yang tersedia saat ini, diperbarui langsung dari data Elea's Invitation." :heading-level="2" />
            </div>
            <div class="row g-4 justify-content-center mt-2">
                @if($registeredCustomersCount > 0)
                    <div class="col-auto stats-col">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-people-fill" aria-hidden="true"></i></div>
                            <div class="stat-info">
                                <h3>{{ number_format($registeredCustomersCount, 0, ',', '.') }}</h3>
                                <p>Pelanggan Terdaftar</p>
                            </div>
                        </div>
                    </div>
                @endif
                @if($availableTemplatesCount > 0)
                    <div class="col-auto stats-col">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-journal-text-fill" aria-hidden="true"></i></div>
                            <div class="stat-info">
                                <h3>{{ number_format($availableTemplatesCount, 0, ',', '.') }}</h3>
                                <p>Template Tersedia</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif
