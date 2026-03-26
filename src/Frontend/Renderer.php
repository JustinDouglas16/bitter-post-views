<?php

declare(strict_types=1);

namespace Bitter\PostViews\Frontend;

use Bitter\PostViews\Settings;

final class Renderer
{
    public function register(): void
    {
        add_shortcode('views', [$this, 'shortcode']);
        add_filter('the_content', [$this, 'appendToContent']);
    }

    /**
     * [views] shortcode.
     *
     * @param array<string,string>|string $atts
     */
    public function shortcode(
        array|string $atts = [],
        ?string $content = null
    ): string {
        $atts = shortcode_atts(
            ['id' => 0, 'prefix' => '', 'suffix' => ' views'],
            is_array($atts) ? $atts : [],
            'views'
        );

        $postId = absint($atts['id']) ?: get_the_ID();

        if (! $postId) {
            return '';
        }

        if (! $this->shouldDisplay()) {
            return '';
        }

        $count = (int) get_post_meta($postId, BPV_META_KEY, true);

        return esc_html(
            $atts['prefix']
                . number_format_i18n($count)
                . $atts['suffix']
        );
    }

    /**
     * Auto-append view count to post content based on display_*
     * settings.
     */
    public function appendToContent(string $content): string
    {
        if (! $this->shouldDisplay()) {
            return $content;
        }

        if (! $this->isAllowedContext()) {
            return $content;
        }

        $postId = get_the_ID();
        if (! $postId) {
            return $content;
        }

        $settings = Settings::instance();
        $template = (string) $settings->get(
            'template',
            '%VIEW_COUNT% views'
        );
        $count = (int) get_post_meta($postId, BPV_META_KEY, true);
        $output = str_replace(
            '%VIEW_COUNT%',
            number_format_i18n($count),
            $template
        );

        return $content
            . '<p class="bpv-post-views">'
            . esc_html($output)
            . '</p>';
    }

    /**
     * The backward-compatible the_views() implementation.
     */
    public function theViews(
        bool $display = true,
        string $prefix = '',
        string $suffix = ' views',
        bool $always = false
    ): string {
        $postId = get_the_ID();

        if (! $postId) {
            return '';
        }

        if (! $always && ! $this->shouldDisplay()) {
            return '';
        }

        $count = (int) get_post_meta($postId, BPV_META_KEY, true);
        $output = $prefix . number_format_i18n($count) . $suffix;

        if ($display) {
            echo esc_html($output);
        }

        return $output;
    }

    /**
     * Return most-viewed posts.
     *
     * @param array<string,mixed> $args
     * @return \WP_Post[]
     */
    public function getMostViewed(array $args = []): array
    {
        return $this->queryByViews('DESC', $args);
    }

    /**
     * Return least-viewed posts.
     *
     * @param array<string,mixed> $args
     * @return \WP_Post[]
     */
    public function getLeastViewed(array $args = []): array
    {
        return $this->queryByViews('ASC', $args);
    }

    /**
     * Primary gate: is frontend rendering active?
     */
    private function shouldDisplay(): bool
    {
        return Settings::instance()->isFrontendEnabled();
    }

    /**
     * Checks the display_* flags against the current request context.
     */
    private function isAllowedContext(): bool
    {
        $settings = Settings::instance();

        if (is_front_page() || is_home()) {
            return (bool) $settings->get('display_home');
        }
        if (is_singular('post')) {
            return (bool) $settings->get('display_single');
        }
        if (is_page()) {
            return (bool) $settings->get('display_page');
        }
        if (is_archive()) {
            return (bool) $settings->get('display_archive');
        }
        if (is_search()) {
            return (bool) $settings->get('display_search');
        }

        return (bool) $settings->get('display_other');
    }

    /**
     * @param 'ASC'|'DESC'        $order
     * @param array<string,mixed> $args
     * @return \WP_Post[]
     */
    private function queryByViews(string $order, array $args): array
    {
        $defaults = [
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => 10,
            'meta_key'       => BPV_META_KEY,
            'orderby'        => 'meta_value_num',
            'order'          => $order,
        ];

        $query = new \WP_Query(array_merge($defaults, $args));

        return $query->posts;
    }
}
