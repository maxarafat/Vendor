<?php
require_once dirname(__DIR__, 3) . '/wp-load.php';
global $wpdb;
$logs = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}vmp_logs ORDER BY id DESC LIMIT 5");
foreach ($logs as $log) {
    echo "ID: {$log->id} | Level: {$log->level} | Message: {$log->message} | Context: {$log->context}\n";
}
