<?php

declare(strict_types=1);

namespace Bitter\PostViews;

final class Autoloader
{
    private const PREFIX = 'Bitter\\PostViews\\';

    public static function register(): void
    {
        spl_autoload_register([self::class, 'load']);
    }

    public static function load(string $class): void
    {
        if (! str_starts_with($class, self::PREFIX)) {
            return;
        }

        $relative = substr($class, strlen(self::PREFIX));
        $file = __DIR__
            . '/'
            . str_replace('\\', '/', $relative)
            . '.php';

        if (is_file($file)) {
            require $file;
        }
    }
}
