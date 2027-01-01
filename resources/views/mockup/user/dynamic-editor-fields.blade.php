<div class="editor-layout">
    {{-- Guided Builder Varian B sidebar: wraps the canonical "Komponen template" tab button. --}}
    @include('mockup.user.partials.guided-steps', [
        'guide' => $guide,
        'tabIndex' => [
            'custom-fields' => ['index' => 0, 'label' => 'Komponen template', 'section' => 'editor-section-dynamic'],
        ],
        'stageNote' => 'Desain versi '.$version->version.' · field hanya berasal dari deklarasi template.',
        'showTools' => false,
    ])
    <div class="editor-form-panel guided-builder-content">
        <section class="editor-tab-content active" id="editor-section-dynamic" data-editor-content="0">
            <form data-editor-form data-tab="custom-fields" data-save-url="{{ route('invitation.tab.save', [$invitation, 'custom-fields']) }}" data-upload-url="{{ route('invitation.media.upload', $invitation) }}">
                @csrf
                <h2>Konten undangan</h2>
                <p>Isi komponen yang disediakan oleh template. Field terkunci hanya dapat diubah oleh pengelola template.</p>
                @foreach(collect($components)->where('active', true)->sortBy('order') as $component)
                    @php
                        $fieldKey = $component['key'];
                        $fieldValue = $values[$fieldKey] ?? $component['default'];
                        $fieldId = 'dynamic-field-'.$fieldKey;
                        $isEditable = (bool) ($component['editable'] ?? false);
                        $inputType = match ($component['type']) {
                            'date', 'countdown' => 'date',
                            'time' => 'time',
                            'datetime' => 'datetime-local',
                            'google_maps', 'video' => 'url',
                            default => 'text',
                        };
                    @endphp
                    <fieldset class="editor-fieldset">
                        <legend>{{ $component['label'] }} @if($component['required'])<span class="text-danger">*</span>@endif</legend>
                        @if(! $isEditable)
                            <input class="form-control" value="{{ is_array($fieldValue) ? json_encode($fieldValue) : $fieldValue }}" disabled>
                            <small class="text-muted">Terkunci oleh admin.</small>
                        @elseif($component['type'] === 'image')
                            <label for="{{ $fieldId }}-upload">Gambar
                                <input id="{{ $fieldId }}-upload" class="form-control" type="file" accept="image/jpeg,image/png,image/webp" data-upload-kind="image" data-upload-target="{{ $fieldId }}">
                            </label>
                            <input type="hidden" id="{{ $fieldId }}" name="custom_fields[{{ $fieldKey }}]" value="{{ $fieldValue }}">
                            <img class="editor-media-preview {{ $fieldValue ? '' : 'd-none' }}" data-media-preview="{{ $fieldId }}" src="{{ $fieldValue ? \Illuminate\Support\Facades\Storage::disk('public')->url($fieldValue) : '' }}" alt="Pratinjau {{ $component['label'] }}">
                        @elseif($component['type'] === 'gallery')
                            <label for="{{ $fieldId }}">Daftar path foto galeri (format JSON array)
                                <textarea id="{{ $fieldId }}" class="form-control" name="custom_fields[{{ $fieldKey }}]" rows="3" data-json-array>{{ json_encode(is_array($fieldValue) ? $fieldValue : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</textarea>
                            </label>
                            <small class="text-muted">Gunakan path media yang sudah diunggah untuk undangan ini.</small>
                        @elseif($component['type'] === 'music_library')
                            <label for="{{ $fieldId }}">Musik aktif
                                <select id="{{ $fieldId }}" class="form-control" name="custom_fields[{{ $fieldKey }}]" @required($component['required'])>
                                    <option value="">Pilih musik</option>
                                    @foreach($musicLibrary as $track)
                                        <option value="{{ $track['path'] }}" @selected($fieldValue === $track['path'])>{{ $track['title'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @elseif($component['type'] === 'rsvp')
                            <input type="hidden" name="custom_fields[{{ $fieldKey }}]" value="0">
                            <label><input type="checkbox" name="custom_fields[{{ $fieldKey }}]" value="1" data-boolean @checked(filter_var($fieldValue, FILTER_VALIDATE_BOOLEAN))> RSVP aktif</label>
                        @elseif(in_array($component['type'], ['textarea', 'rich_text', 'love_story', 'guest_wishes', 'location', 'bank_account', 'gift'], true))
                            <label for="{{ $fieldId }}">{{ $component['label'] }}
                                <textarea id="{{ $fieldId }}" class="form-control" name="custom_fields[{{ $fieldKey }}]" rows="4" maxlength="{{ $component['max_length'] }}" @required($component['required'])>{{ is_scalar($fieldValue) ? $fieldValue : '' }}</textarea>
                            </label>
                        @else
                            <label for="{{ $fieldId }}">{{ $component['label'] }}
                                <input id="{{ $fieldId }}" class="form-control" type="{{ $inputType }}" name="custom_fields[{{ $fieldKey }}]" value="{{ is_scalar($fieldValue) ? $fieldValue : '' }}" maxlength="{{ $component['max_length'] }}" @required($component['required'])>
                            </label>
                        @endif
                    </fieldset>
                @endforeach
            </form>
        </section>
    </div>
    <aside class="editor-preview-panel">
        <div class="preview-toolbar">
            <div class="device-toggle" aria-label="Ukuran preview">
                <button class="active" type="button" data-preview-device="mobile" aria-label="Preview ponsel"><i class="bi bi-phone"></i></button>
                <button type="button" data-preview-device="desktop" aria-label="Preview desktop"><i class="bi bi-display"></i></button>
            </div>
            <span id="previewScale">Ponsel</span>
            <button class="btn btn-sm btn-dashboard-outline" type="button" id="refreshPreview">Muat ulang preview</button>
        </div>
        <div class="live-preview-frame mobile"><iframe id="livePreview" title="Pratinjau undangan" src="{{ route('invitation.preview', $invitation) }}"></iframe></div>
    </aside>
</div>
