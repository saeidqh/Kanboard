<?php

namespace Kanboard\Plugin\ProfessionalProjectNav;

use Kanboard\Core\Plugin\Base;

/**
 * Professional Project Nav
 *
 * - Hides core "List" in the project view switcher
 * - Inserts "Request" in that switcher (same row as Overview / Board / …)
 * - Adds a permanent Request shortcut next to the project selector in the top header
 * - Styles stay compatible with WrikeTheme float layout (no board shift)
 */
class Plugin extends Base
{
    public function initialize()
    {
        // In the project view switcher (Overview | Board | List | …)
        $this->template->hook->attach(
            'template:project-header:view-switcher-before-task-list',
            'ProfessionalProjectNav:header/request_button'
        );

        // Source node for permanent Request button (JS moves it next to project selector)
        // Core/WrikeTheme have no board-selector:after hook, so we use layout:top + JS.
        $this->template->hook->attach(
            'template:layout:top',
            'ProfessionalProjectNav:header/top_request_fallback'
        );

        $this->hook->on('template:layout:css', array(
            'template' => 'plugins/ProfessionalProjectNav/Assets/css/professional_nav.css',
        ));
        $this->hook->on('template:layout:js', array(
            'template' => 'plugins/ProfessionalProjectNav/Assets/js/professional_nav.js',
        ));
    }

    public function getPluginName()
    {
        return 'Professional Project Nav';
    }

    public function getPluginDescription()
    {
        return 'Clean project header nav: hide List, show Request in switcher + permanent Request next to project selector. Compatible with WrikeTheme.';
    }

    public function getPluginAuthor()
    {
        return 'SinaEP / Custom';
    }

    public function getPluginVersion()
    {
        return '1.1.0';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.0';
    }
}
