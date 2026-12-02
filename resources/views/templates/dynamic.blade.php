<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if($description)<meta name="description" content="{{ $description }}">@endif
    <style>
        body { margin: 0; padding: 1.5rem; font-family: Georgia, serif; color: #302a24; background: #f7f3ed; }
        .invitation-field { margin: 1rem auto; max-width: 48rem; text-align: center; }
        .invitation-field-label { display: block; font-size: .85rem; opacity: .7; }
        .invitation-field-value { font-size: 1.1rem; white-space: normal; }
        .invitation-field-value img { max-width: 100%; height: auto; }
        .invitation-field-value audio { max-width: 100%; }
        .dynamic-preview-notice { margin: 0 auto 1rem; max-width: 48rem; padding: .75rem; background: #fff3cd; }
    </style>
</head>
<body>
    @if($previewMode)<p class="dynamic-preview-notice">Pratinjau undangan — belum dipublikasikan.</p>@endif
    {!! $renderedMarkup !!}
</body>
</html>
