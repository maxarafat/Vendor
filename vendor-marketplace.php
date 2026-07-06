<?php
/**
 * Plugin Name: Vendor Marketplace
 * Description: نظام سوق البائعين المتكامل لـ WooCommerce
 * Version: 2.1.0
 * Author: VMP Team
 * Text Domain: vmp
 * Domain Path: /languages
 * Requires PHP: 8.1
 * Requires at least: 6.0
 * WC requires at least: 7.0
 */

if (!defined('ABSPATH')) {
    exit;
}

define('VMP_VERSION', '2.1.0');
define('VMP_PLUGIN_FILE', __FILE__);
define('VMP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('VMP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('VMP_PLUGIN_BASENAME', plugin_basename(__FILE__));

// =====================================================
// 1. عند التفعيل: انشاء الصفحات + Rewrite Rules
// =====================================================
register_activation_hook(VMP_PLUGIN_FILE, static function (): void {
    $page = get_page_by_path('vendor-store');
    if (!$page) {
        $page_id = wp_insert_post([
            'post_title'     => __('متجر البائع', 'vmp'),
            'post_name'      => 'vendor-store',
            'post_content'   => '[vmp_vendor_store]',
            'post_status'    => 'publish',
            'post_type'      => 'page',
            'comment_status' => 'closed',
            'ping_status'    => 'closed',
            'meta_input'     => [
                '_vmp_virtual_page' => '1',
            ],
        ]);
    } else {
        $page_id = $page->ID;
        if (strpos($page->post_content, '[vmp_vendor_store]') === false) {
            wp_update_post([
                'ID'           => $page_id,
                'post_content' => '[vmp_vendor_store]',
            ]);
        }
    }

    add_rewrite_rule(
        '^store/([^/]+)/?$',
        'index.php?page_id=' . $page_id . '&vendor_store=$matches[1]',
        'top'
    );
    flush_rewrite_rules();
});

// =====================================================
// 2. تسجيل Rewrite Rule في كل تحميل
//    (query_vars / redirect_canonical / the_content
//     مُسجَّلة داخل VendorServiceProvider فقط)
// =====================================================
add_action('init', static function (): void {
    $page = get_page_by_path('vendor-store');
    if (!$page) {
        return;
    }
    add_rewrite_rule(
        '^store/([^/]+)/?$',
        'index.php?page_id=' . $page->ID . '&vendor_store=$matches[1]',
        'top'
    );
});

// =====================================================
// 3. تحميل النظام
// =====================================================
if (file_exists(VMP_PLUGIN_DIR . 'vendor/autoload.php')) {
    require_once VMP_PLUGIN_DIR . 'vendor/autoload.php';
}

require_once VMP_PLUGIN_DIR . 'app/Support/helpers.php';

\VMP\Support\LegacyCompat::register();

$app = require VMP_PLUGIN_DIR . 'app/bootstrap.php';
$app->register();

// =====================================================
// 4. التشغيل على plugins_loaded (بعد WooCommerce)
// =====================================================
add_action('plugins_loaded', static function () use ($app): void {

    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', static function (): void {
            echo '<div class="error notice is-dismissible"><p>';
            echo '<strong>Vendor Marketplace</strong> ';
            esc_html_e('يتطلب تثبيت وتفعيل إضافة WooCommerce.', 'vmp');
            echo '</p><p>';
            printf(
                '<a href="%s" class="button button-primary">%s</a>',
                esc_url(admin_url('plugin-install.php?s=woocommerce&tab=search&type=term')),
                esc_html__('تثبيت WooCommerce', 'vmp')
            );
            echo '</p></div>';
        });
        return;
    }

    $app->boot();

}, 10);
