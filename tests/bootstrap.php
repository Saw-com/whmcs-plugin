<?php

/**
 * Stubs only the WHMCS surface the module touches, mirroring the published
 * class reference, then loads the module as WHMCS would.
 */

namespace WHMCS\Module\Addon {
    class Setting
    {
        public static $rows = [];
        public static $reads = [];

        public static function module($module)
        {
            self::$reads[] = $module;

            return new SettingQuery($module === 'sawbroker' ? self::$rows : []);
        }
    }

    class SettingQuery
    {
        private $rows;

        public function __construct(array $rows)
        {
            $this->rows = $rows;
        }

        public function get()
        {
            return $this->rows;
        }
    }
}

namespace WHMCS\View\Menu {
    class Item
    {
        public $children = [];

        public function getChild($name)
        {
            return $this->children[$name] ?? null;
        }

        public function addChild($name, $attributes = [])
        {
            $this->children[$name] = $attributes;

            return $this;
        }
    }
}

namespace {
    define('WHMCS', true);
    define('SAWBROKER_DIR', dirname(__DIR__) . '/modules/addons/sawbroker');

    $GLOBALS['HOOKS'] = [];
    $GLOBALS['ACTIVITY'] = [];

    function add_hook($name, $priority, $callback)
    {
        $GLOBALS['HOOKS'][$name] = $callback;
    }

    function logActivity($message)
    {
        $GLOBALS['ACTIVITY'][] = $message;
    }

    function sawbroker_test_settings(array $settings)
    {
        \WHMCS\Module\Addon\Setting::$rows = [];
        foreach ($settings as $setting => $value) {
            \WHMCS\Module\Addon\Setting::$rows[] = (object) ['setting' => $setting, 'value' => $value];
        }
    }

    require_once SAWBROKER_DIR . '/sawbroker.php';
    require_once SAWBROKER_DIR . '/hooks.php';
}
