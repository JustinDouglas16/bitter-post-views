<?php

declare(strict_types=1);

namespace Bitter\PostViews;

use Bitter\PostViews\Admin\AdminColumns;
use Bitter\PostViews\Admin\OptionsPage;
use Bitter\PostViews\Ajax\IncrementViews;
use Bitter\PostViews\Frontend\Renderer;
use Bitter\PostViews\Frontend\Tracker;
use Bitter\PostViews\Rest\ViewsField;

final class Plugin
{
    public function init(): void
    {
        Settings::instance();

        if (is_admin()) {
            (new AdminColumns())->register();
            (new OptionsPage())->register();
        }

        (new IncrementViews())->register();

        if (! is_admin()) {
            (new Tracker())->register();
            (new Renderer())->register();
        }

        (new ViewsField())->register();
    }
}
