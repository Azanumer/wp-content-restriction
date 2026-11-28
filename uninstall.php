<?php
/**
 * Uninstall WP Content Restriction — remove restriction meta from all posts.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_wcr_roles' ) );
$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_wcr_teaser' ) );
