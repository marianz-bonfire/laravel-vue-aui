<?php

namespace App\Enums;

/**
 * Lozenge / badge appearances supported by vue-atlas (VaLozenge "type").
 *
 * This is the one closed set in the app: it is defined by the UI library, not by business data,
 * so it is an enum. The front end receives it from /api/lookups and never redefines it.
 */
enum Appearance: string
{
    case Default = 'default';
    case Primary = 'primary';
    case Success = 'success';
    case Warning = 'warning';
    case Danger = 'danger';
    case Subtle = 'subtle';
    case Help = 'help';

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(
            fn (self $case) => ['value' => $case->value, 'label' => $case->name],
            self::cases(),
        );
    }
}
