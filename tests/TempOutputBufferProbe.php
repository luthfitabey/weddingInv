
<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function probe(string $label, callable $callback): void
{
    $before = ob_get_level();

    try {
        $callback();
    } finally {
        $after = ob_get_level();

        fwrite(STDERR, sprintf(
            "%s: before=%d after=%d delta=%+d\n",
            $label,
            $before,
            $after,
            $after - $before
        ));

        while (ob_get_level() > $before) {
            ob_end_clean();
        }
    }
}

probe('Blade page only', function () {
    view('public.page', [
        'page' => null,
        'legalTitle' => 'Syarat dan Ketentuan',
        'isPublished' => false,
        'isPreview' => false,
        'siteSettings' => [],
    ])->render();
});
