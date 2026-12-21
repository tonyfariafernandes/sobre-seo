<?php
/**
 * Attachment pages: redirected (301) to the file itself, or to the content they belong to.
 * WordPress 6.4+ can turn these pages off natively for new sites; this setting covers older sites too.
 */

namespace Sobre\SEO\Front;

use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class Attachments {

	public function __construct() {
		if (Settings::get('redirect_attachments')) {
			add_action('template_redirect', [$this, 'redirect'], 1);
		}
	}

	public function redirect(): void {
		if (!is_attachment()) {
			return;
		}
		$post = get_queried_object();
		if (!$post instanceof \WP_Post) {
			return;
		}
		if ($post->post_parent && get_post_status($post->post_parent) === 'publish') {
			wp_safe_redirect(get_permalink($post->post_parent), 301);
			exit;
		}
		// The file URL comes from WordPress itself and may be on a media domain (CDN)
		$file = wp_get_attachment_url($post->ID);
		if ($file) {
			wp_redirect($file, 301); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
			exit;
		}
	}
}
