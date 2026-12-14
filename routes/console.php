<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/*
 * Export lang/{locale}/*.php to an ES module consumed by vue-i18n.
 * Laravel placeholders (":name") become vue-i18n placeholders ("{name}").
 * Replaces the abandoned martinlindhe/laravel-vue-i18n-generator package.
 */
Artisan::command('lang:js {--output=resources/js/vue-i18n-locales.generated.js}', function () {
    $convert = function (mixed $value) use (&$convert): mixed {
        if (is_array($value)) {
            return array_map($convert, $value);
        }

        return is_string($value) ? preg_replace('/(?<![\w:]):([a-zA-Z_][a-zA-Z0-9_]*)/', '{$1}', $value) : $value;
    };

    $messages = [];

    foreach (File::directories(lang_path()) as $localeDir) {
        $locale = basename($localeDir);

        foreach (File::files($localeDir) as $file) {
            if ($file->getExtension() === 'php') {
                $messages[$locale][$file->getFilenameWithoutExtension()] = $convert(require $file->getPathname());
            }
        }
    }

    $json = json_encode($messages, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    File::put(base_path($this->option('output')), "export default {$json};\n");

    $this->info('Wrote '.$this->option('output'));
})->purpose('Generate vue-i18n messages from the lang directory');
