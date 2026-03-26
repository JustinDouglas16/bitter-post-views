<?php

declare(strict_types=1);

namespace Bitter\PostViews;

final class Settings
{
    /** Singleton so options are loaded once per request. */
    private static ?self $instance = null;

    /** @var array<string,mixed> */
    private array $options;

    /** Default option values. */
    private const DEFAULTS = [
        'count'              => 1,   // 1 = everyone, 0 = guests, 2 = registered
        'exclude_bots'       => 1,
        'display_home'       => 0,
        'display_single'     => 0,
        'display_page'       => 0,
        'display_archive'    => 0,
        'display_search'     => 0,
        'display_other'      => 0,
        'use_ajax'           => 1,
        'template'           => '%VIEW_COUNT% views',
        'most_viewed_template' => '<li><a href="%POST_URL%">%POST_TITLE%</a> — %VIEW_COUNT%</li>',
        'frontend_enabled'   => 0,   // OFF by default
        'version'            => BPV_VERSION,
    ];

    private function __construct()
    {
        $raw = get_option(BPV_OPTIONS_KEY, []);
        $this->options = is_array($raw)
            ? array_merge(self::DEFAULTS, $raw)
            : self::DEFAULTS;
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Retrieve a single option value.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->options[$key] ?? $default;
    }

    /**
     * Return the full options array.
     *
     * @return array<string,mixed>
     */
    public function all(): array
    {
        return $this->options;
    }

    /**
     * Persist the options array to the database.
     *
     * @param array<string,mixed> $values
     */
    public function save(array $values): void
    {
        $this->options = array_merge($this->options, $values);
        update_option(BPV_OPTIONS_KEY, $this->options);
    }

    /**
     * Is frontend display enabled?
     */
    public function isFrontendEnabled(): bool
    {
        return (bool) ($this->options['frontend_enabled'] ?? false);
    }

    /**
     * Run on plugin activation. Handles both fresh installs and
     * migrations from an older version.
     */
    public static function activate(): void
    {
        $existing = get_option(BPV_OPTIONS_KEY, false);

        if ($existing === false) {
            // Fresh install – store defaults.
            update_option(BPV_OPTIONS_KEY, self::DEFAULTS);
            return;
        }

        // Existing install – merge new keys (frontend_enabled → 0).
        if (is_array($existing)) {
            $migrated = array_merge(self::DEFAULTS, $existing);

            // Force frontend_enabled OFF for migrated installs that
            // never had the key.
            if (! array_key_exists('frontend_enabled', $existing)) {
                $migrated['frontend_enabled'] = 0;
            }

            $migrated['version'] = BPV_VERSION;
            update_option(BPV_OPTIONS_KEY, $migrated);
        }
    }
}
