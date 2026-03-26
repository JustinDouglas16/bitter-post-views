<?php

declare(strict_types=1);

namespace Bitter\PostViews\Admin;

final class AdminColumns
{
    public function register(): void
    {
        add_filter(
            'manage_posts_columns',
            [$this, 'addColumn']
        );

        add_action(
            'manage_posts_custom_column',
            [$this, 'renderColumn'],
            10,
            2
        );

        add_filter(
            'manage_edit-post_sortable_columns',
            [$this, 'sortableColumn']
        );

        add_action('pre_get_posts', [$this, 'orderByViews']);
    }

    /**
     * @param array<string,string> $columns
     * @return array<string,string>
     */
    public function addColumn(array $columns): array
    {
        $columns[BPV_META_KEY] = __('Views', 'bitter-post-views');
        return $columns;
    }

    public function renderColumn(string $column, int $postId): void
    {
        if ($column !== BPV_META_KEY) {
            return;
        }

        $count = (int) get_post_meta($postId, BPV_META_KEY, true);
        echo esc_html(number_format_i18n($count));
    }

    /**
     * @param array<string,string> $columns
     * @return array<string,string>
     */
    public function sortableColumn(array $columns): array
    {
        $columns[BPV_META_KEY] = BPV_META_KEY;
        return $columns;
    }

    public function orderByViews(\WP_Query $query): void
    {
        if (! is_admin() || ! $query->is_main_query()) {
            return;
        }

        if ($query->get('orderby') !== BPV_META_KEY) {
            return;
        }

        $query->set('meta_key', BPV_META_KEY);
        $query->set('orderby', 'meta_value_num');
    }
}