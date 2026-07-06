<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

if (!get_option('vmp_delete_data_on_uninstall', false)) {
    return;
}

if (!defined('VMP_PLUGIN_DIR')) {
    define('VMP_PLUGIN_DIR', plugin_dir_path(__FILE__));
}

$autoload = VMP_PLUGIN_DIR . 'vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

if (class_exists(\VMP\Core\Install::class)) {
    \VMP\Core\Install::uninstall();
}
