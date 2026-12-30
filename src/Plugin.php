<?php
/**
 * Boot. When another SEO plugin is active, Sobre SEO writes no tags (title, description, robots, sharing tags,
 * structured data, robots.txt) to avoid duplicates: only the clean-up, the attachment redirect and IndexNow run.
 */

namespace Sobre\SEO;

defined('ABSPATH') || exit;

final class Plugin {

	/** Another SEO plugin is active: its name, or null. */
	public static function other_seo_plugin(): ?string {
		$plugins = [
			'Yoast SEO' => defined('WPSEO_VERSION'),
			'Rank Math' => class_exists('RankMath'),
			'All in One SEO' => defined('AIOSEO_VERSION'),
			'SEOPress' => defined('SEOPRESS_VERSION'),
			'The SEO Framework' => defined('THE_SEO_FRAMEWORK_VERSION'),
			'Slim SEO' => defined('SLIM_SEO_VER'),
		];

		return array_search(true, $plugins, true) ?: null;
	}

	public static function boot(): void {
		// Regular plugins: WordPress loads the bundled translations itself (Domain Path header). Not for must-use plugins.
		if (strpos(wp_normalize_path(SOBRE_SEO_FILE), wp_normalize_path(WPMU_PLUGIN_DIR) . '/') === 0) {
			add_action('init', function () {
				load_textdomain('sobre-seo', SOBRE_SEO_DIR . '/languages/sobre-seo-' . determine_locale() . '.mo');
			}, 0);
		}

		if (is_admin()) {
			new Admin\SettingsPage();
		}

		// Tools that never conflict with another SEO plugin
		new Front\Cleanup();
		new Front\Attachments();
		if (Settings::get('indexnow')) {
			new IndexNow();
		}

		// Tags: only when no other SEO plugin writes them
		add_action('init', function () {
			if (self::other_seo_plugin()) {
				return;
			}
			// The meta and fields of the SEO box: also for the REST API, which saves them from the block editor
			new Admin\MetaBox();
			if (is_admin()) {
				new Admin\Columns();
				new Admin\UserProfile();
			}
			new Front\Head();
			new Front\Schema();
			new Front\Robots();
			new Front\RobotsTxt();
			new Front\Sitemaps();
		}, 1);
	}
}
