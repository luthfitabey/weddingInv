<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if($description)<meta name="description" content="{{ $description }}">@endif
    <style>
        body { margin: 0; padding: 1.5rem; font-family: var(--font-body, Georgia), serif; color: #302a24; background: var(--theme-secondary, #f7f3ed); }
        body h1, body h2, body h3 { color: var(--theme-primary, #302a24); font-family: var(--font-heading, Georgia), serif; }
        .invitation-field { margin: 1rem auto; max-width: 48rem; text-align: center; }
        .invitation-field-label { display: block; font-size: .85rem; opacity: .7; }
        .invitation-field-value { font-size: 1.1rem; white-space: normal; }
        .invitation-field-value img { max-width: 100%; height: auto; }
        .invitation-field-value audio { max-width: 100%; }
        .dynamic-preview-notice { margin: 0 auto 1rem; max-width: 48rem; padding: .75rem; background: #fff3cd; }
    </style>
</head>
<body style="--theme-primary: {{ $theme['primary'] ?? '#9d8663' }}; --theme-secondary: {{ $theme['secondary'] ?? '#f4efe5' }}; --theme-accent: {{ $theme['accent'] ?? '#b08d57' }}; --font-heading: '{{ $theme['font_heading'] ?? 'Cormorant Garamond' }}'; --font-body: '{{ $theme['font_body'] ?? 'Inter' }}';">
    @if($previewMode)<p class="dynamic-preview-notice">Pratinjau undangan — belum dipublikasikan.</p>@endif
    {!! $renderedMarkup !!}
</body>
</html>
