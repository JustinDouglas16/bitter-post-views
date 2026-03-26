<?php

declare(strict_types=1);

namespace Bitter\PostViews\Rest;

/**
 * Registers a `views` field on the post REST API object so headless
 * consumers can read the count.
 */
final class ViewsField
{
    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerField']);
    }

    public function registerField(): void
    {
        register_rest_field('post', BPV_META_KEY, [
            'get_callback' => static function (array $post): int {
                return (int) get_post_meta(
                    $post['id'],
                    BPV_META_KEY,
                    true
                );
            },
            'update_callback' => null,
            'schema' => [
                'description' => 'Total post view count.',
                'type'        => 'integer',
                'context'     => ['view', 'edit'],
            ],
        ]);
    }
}
