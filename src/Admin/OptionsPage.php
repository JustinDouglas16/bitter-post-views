<?php

declare(strict_types=1);

namespace Bitter\PostViews\Admin;

use Bitter\PostViews\Settings;

final class OptionsPage
{
    public function register(): void
    {
        add_action('admin_menu', [$this, 'addMenu']);
        add_action('admin_init', [$this, 'handleSave']);
    }

    public function addMenu(): void
    {
        add_options_page(
            __('Post Views Settings', 'bitter-post-views'),
            __('Post Views', 'bitter-post-views'),
            'manage_options',
            'bitter-post-views',
            [$this, 'render']
        );
    }

    public function handleSave(): void
    {
        if (
            ! isset($_POST['bpv_save_settings'])
            || ! check_admin_referer('bpv_options_nonce', 'bpv_nonce')
        ) {
            return;
        }

        if (! current_user_can('manage_options')) {
            return;
        }

        $settings = Settings::instance();
        $settings->save([
            'frontend_enabled' => isset($_POST['frontend_enabled']) ? 1 : 0,
            'count'            => absint($_POST['count'] ?? 1),
            'exclude_bots'     => isset($_POST['exclude_bots']) ? 1 : 0,
            'use_ajax'         => isset($_POST['use_ajax']) ? 1 : 0,
            'display_home'     => isset($_POST['display_home']) ? 1 : 0,
            'display_single'   => isset($_POST['display_single']) ? 1 : 0,
            'display_page'     => isset($_POST['display_page']) ? 1 : 0,
            'display_archive'  => isset($_POST['display_archive']) ? 1 : 0,
            'display_search'   => isset($_POST['display_search']) ? 1 : 0,
            'display_other'    => isset($_POST['display_other']) ? 1 : 0,
            'template'         => sanitize_text_field(
                wp_unslash($_POST['template'] ?? '%VIEW_COUNT% views')
            ),
            'most_viewed_template' => sanitize_text_field(
                wp_unslash(
                    $_POST['most_viewed_template']
                        ?? '<li><a href="%POST_URL%">%POST_TITLE%</a> — %VIEW_COUNT%</li>'
                )
            ),
        ]);

        add_settings_error(
            'bpv_messages',
            'bpv_updated',
            __('Settings saved.', 'bitter-post-views'),
            'updated'
        );
    }

    public function render(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $opts = Settings::instance()->all();

?>
        <div class="wrap">
            <h1><?php esc_html_e(
                    'Bitter Post Views Settings',
                    'bitter-post-views'
                ); ?></h1>

            <?php settings_errors('bpv_messages'); ?>

            <form method="post" action="">
                <?php wp_nonce_field('bpv_options_nonce', 'bpv_nonce'); ?>

                <table class="form-table" role="presentation">

                    <!-- Frontend Enabled -->
                    <tr>
                        <th scope="row">
                            <?php esc_html_e(
                                'Display views on the frontend',
                                'bitter-post-views'
                            ); ?>
                        </th>
                        <td>
                            <label>
                                <input
                                    type="checkbox"
                                    name="frontend_enabled"
                                    id="bpv-frontend-enabled"
                                    value="1"
                                    <?php checked(
                                        $opts['frontend_enabled'],
                                        1
                                    ); ?> />
                                <?php esc_html_e(
                                    'Enable frontend view counts',
                                    'bitter-post-views'
                                ); ?>
                            </label>
                            <p class="description">
                                <?php esc_html_e(
                                    'When unchecked, view counting still runs '
                                        . 'but counts are hidden from visitors.',
                                    'bitter-post-views'
                                ); ?>
                            </p>
                        </td>
                    </tr>

                    <!-- Count Views From -->
                    <tr>
                        <th scope="row">
                            <?php esc_html_e(
                                'Count views from',
                                'bitter-post-views'
                            ); ?>
                        </th>
                        <td>
                            <select name="count">
                                <option value="0" <?php selected(
                                                        $opts['count'],
                                                        0
                                                    ); ?>>
                                    <?php esc_html_e(
                                        'Guests only',
                                        'bitter-post-views'
                                    ); ?>
                                </option>
                                <option value="1" <?php selected(
                                                        $opts['count'],
                                                        1
                                                    ); ?>>
                                    <?php esc_html_e(
                                        'Everyone',
                                        'bitter-post-views'
                                    ); ?>
                                </option>
                                <option value="2" <?php selected(
                                                        $opts['count'],
                                                        2
                                                    ); ?>>
                                    <?php esc_html_e(
                                        'Registered users only',
                                        'bitter-post-views'
                                    ); ?>
                                </option>
                            </select>
                        </td>
                    </tr>

                    <!-- Exclude Bots -->
                    <tr>
                        <th scope="row">
                            <?php esc_html_e(
                                'Exclude bots',
                                'bitter-post-views'
                            ); ?>
                        </th>
                        <td>
                            <label>
                                <input
                                    type="checkbox"
                                    name="exclude_bots"
                                    value="1"
                                    <?php checked(
                                        $opts['exclude_bots'],
                                        1
                                    ); ?> />
                                <?php esc_html_e(
                                    'Do not count views from known bots',
                                    'bitter-post-views'
                                ); ?>
                            </label>
                        </td>
                    </tr>

                    <!-- Use AJAX -->
                    <tr>
                        <th scope="row">
                            <?php esc_html_e(
                                'Use AJAX',
                                'bitter-post-views'
                            ); ?>
                        </th>
                        <td>
                            <label>
                                <input
                                    type="checkbox"
                                    name="use_ajax"
                                    value="1"
                                    <?php checked(
                                        $opts['use_ajax'],
                                        1
                                    ); ?> />
                                <?php esc_html_e(
                                    'Use AJAX to count views (cache-friendly)',
                                    'bitter-post-views'
                                ); ?>
                            </label>
                        </td>
                    </tr>

                    <!-- Display Locations (gated by frontend_enabled) -->
                    <tr class="bpv-display-option">
                        <th scope="row">
                            <?php esc_html_e(
                                'Display on',
                                'bitter-post-views'
                            ); ?>
                        </th>
                        <td>
                            <?php
                            $locations = [
                                'display_home'    => __(
                                    'Home',
                                    'bitter-post-views'
                                ),
                                'display_single'  => __(
                                    'Single posts',
                                    'bitter-post-views'
                                ),
                                'display_page'    => __(
                                    'Pages',
                                    'bitter-post-views'
                                ),
                                'display_archive' => __(
                                    'Archive',
                                    'bitter-post-views'
                                ),
                                'display_search'  => __(
                                    'Search results',
                                    'bitter-post-views'
                                ),
                                'display_other'   => __(
                                    'Other',
                                    'bitter-post-views'
                                ),
                            ];
                            foreach ($locations as $key => $label) : ?>
                                <label style="display:block;margin-bottom:4px">
                                    <input
                                        type="checkbox"
                                        name="<?php echo esc_attr($key); ?>"
                                        value="1"
                                        <?php checked($opts[$key], 1); ?> />
                                    <?php echo esc_html($label); ?>
                                </label>
                            <?php endforeach; ?>
                        </td>
                    </tr>

                    <!-- Template -->
                    <tr class="bpv-display-option">
                        <th scope="row">
                            <?php esc_html_e(
                                'Views template',
                                'bitter-post-views'
                            ); ?>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="template"
                                id="bpv-template"
                                value="<?php echo esc_attr(
                                            $opts['template']
                                        ); ?>"
                                class="large-text" />
                            <p class="description">
                                <?php esc_html_e(
                                    'Use %VIEW_COUNT% for the number. '
                                        . 'Example: %VIEW_COUNT% views',
                                    'bitter-post-views'
                                ); ?>
                            </p>
                            <p>
                                <button
                                    type="button"
                                    class="button"
                                    data-bpv-preset="template"
                                    data-bpv-value="%VIEW_COUNT% views">
                                    <?php esc_html_e(
                                        'Reset to default',
                                        'bitter-post-views'
                                    ); ?>
                                </button>
                            </p>
                        </td>
                    </tr>

                    <!-- Most Viewed Template -->
                    <tr class="bpv-display-option">
                        <th scope="row">
                            <?php esc_html_e(
                                'Most/Least viewed template',
                                'bitter-post-views'
                            ); ?>
                        </th>
                        <td>
                            <input
                                type="text"
                                name="most_viewed_template"
                                id="bpv-most-viewed-template"
                                value="<?php echo esc_attr(
                                            $opts['most_viewed_template']
                                        ); ?>"
                                class="large-text" />
                            <p class="description">
                                <?php esc_html_e(
                                    'Tokens: %POST_TITLE%, %POST_URL%, '
                                        . '%VIEW_COUNT%, %POST_EXCERPT%',
                                    'bitter-post-views'
                                ); ?>
                            </p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(
                    __('Save Settings', 'bitter-post-views'),
                    'primary',
                    'bpv_save_settings'
                ); ?>
            </form>
        </div>
        <script src="<?php echo esc_url(
                            BPV_PLUGIN_URL . 'assets/js/postviews-options.js'
                        ); ?>?ver=<?php echo esc_attr(BPV_VERSION); ?>"></script>
<?php
    }
}
