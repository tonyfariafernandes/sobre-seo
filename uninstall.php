<?php
/**
 * Uninstall: removes the plugin's settings when it is deleted from the Plugins screen (not when it is deactivated).
 * The SEO title, description and robots of each content are kept (post meta _sobre_seo_*), so that nothing written
 * by hand is lost if the plugin is installed again.
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

delete_option('sobre_seo_settings');
delete_option('sobre_seo_indexnow_key');
