<?php
/**
 * <head> clean-up: WordPress version, RSD, Windows Live Writer, shortlink, REST API and oEmbed discovery links,
 * previous/next links. Feed links and emoji scripts are separate settings.
 */

namespace Sobre\SEO\Front;

use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class Cleanup {

	public function __construct() {
		if (Settings::get('cleanup_head')) {
			add_action('init', [$this, 'head']);
		}
		if (Settings::get('cleanup_feeds')) {
			add_action('init', [$this, 'feeds']);
		}
		if (Settings::get('disable_emoji')) {
			add_action('init', [$this, 'emoji']);
		}
	}

	public function head(): void {
		remove_action('wp_head', 'wp_generator');
		remove_action('wp_head', 'rsd_link');
		remove_action('wp_head', 'wlwmanifest_link');
		remove_action('wp_head', 'wp_shortlink_wp_head');
		remove_action('wp_head', 'rest_output_link_wp_head');
		remove_action('template_redirect', 'rest_output_link_header', 11);
		remove_action('wp_head', 'wp_oembed_add_discovery_links');
		remove_action('wp_head', 'adjacent_posts_rel_link_wp_head');
	}

	public function feeds(): void {
		remove_action('wp_head', 'feed_links', 2);
		remove_action('wp_head', 'feed_links_extra', 3);
	}

	public function emoji(): void {
		remove_action('wp_head', 'print_emoji_detection_script', 7);
		remove_action('admin_print_scripts', 'print_emoji_detection_script');
		remove_action('wp_print_styles', 'print_emoji_styles');
		remove_action('admin_print_styles', 'print_emoji_styles');
		remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
		remove_action('admin_enqueue_scripts', 'wp_enqueue_emoji_styles');
		remove_filter('the_content_feed', 'wp_staticize_emoji');
		remove_filter('comment_text_rss', 'wp_staticize_emoji');
		remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
		// No DNS prefetch of the emoji CDN either
		add_filter('emoji_svg_url', '__return_false');
	}
}
