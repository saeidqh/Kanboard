<?php

namespace Kanboard\Plugin\BoardTaskSort;

use Kanboard\Core\Plugin\Base;

/**
 * Sort board cards by creation date then priority.
 */
class Plugin extends Base
{
    public function initialize()
    {
        $this->container['boardFormatter'] = $this->container->factory(function ($c) {
            return new Formatter\SortedBoardFormatter($c);
        });
    }

    public function getPluginName()
    {
        return 'Board Task Sort';
    }

    public function getPluginDescription()
    {
        return 'Sort board task cards by creation date (newest first), then by priority (Critical → High → Medium → Low).';
    }

    public function getPluginAuthor()
    {
        return 'SinaEP / Custom';
    }

    public function getPluginVersion()
    {
        return '1.0.0';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.0';
    }
}
