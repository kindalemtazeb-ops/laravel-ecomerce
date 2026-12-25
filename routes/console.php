<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('vendors:remind-incomplete')
    ->hourly()
    ->withoutOverlapping();

Artisan::command('i18n:check', function (): int {
    $locales = ['en', 'am', 'om', 'ti', 'ar'];
    $dicts = [];

    foreach ($locales as $locale) {
        $path = resource_path("lang/{$locale}.json");
        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data)) {
            $this->error("Invalid JSON in {$path}");

            return self::FAILURE;
        }
        $dicts[$locale] = $data;
    }

    $allKeys = array_keys(array_merge(...array_values($dicts)));
    $failures = 0;

    foreach ($locales as $locale) {
        $missing = array_diff($allKeys, array_keys($dicts[$locale]));
        if ($missing !== []) {
            $failures += count($missing);
            $this->error("{$locale}.json is missing ".count($missing).' keys: '.implode(', ', array_slice($missing, 0, 10)));
        }
    }

    if ($failures > 0) {
        return self::FAILURE;
    }

    $this->info('All '.count($allKeys).' translation keys are present across '.implode(', ', $locales).'.');

    return self::SUCCESS;
})->purpose('Verify translation key parity across all supported locales');
