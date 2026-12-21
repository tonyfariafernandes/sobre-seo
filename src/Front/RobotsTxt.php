<?php
/**
 * Virtual robots.txt: the rules typed in the settings replace WordPress's default ones, and the sitemap line is
 * added if missing. No file is written. A real robots.txt file at the public root of the site (WordPress folder,
 * or web/ for Bedrock) is served by the web server before WordPress and takes precedence: the settings page shows it.
 */

namespace Sobre\SEO\Front;

use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class RobotsTxt {

	public function __construct() {
		add_filter('robots_txt', [$this, 'content'], 20, 2);
	}

	public function content($output, $public) {
		// Site hidden from search engines: WordPress's own "Disallow: /" stays
		if (!$public) {
			return $output;
		}

		$rules = trim((string) Settings::get('robots_txt'));
		if ($rules === '') {
			return $output;
		}

		$sitemap = get_sitemap_url('index');
		if ($sitemap && stripos($rules, 'sitemap:') === false) {
			$rules .= "\n\nSitemap: " . $sitemap;
		}

		return $rules . "\n";
	}

	/** Search engines and AI assistants whose robots should be able to read the site. */
	const ROBOTS = ['Googlebot', 'Bingbot', 'OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'PerplexityBot'];

	/**
	 * Robots of ROBOTS that the rules keep out of the whole site: their own group (or the "*" group when they have
	 * none) contains "Disallow: /" without "Allow: /".
	 */
	public static function blocked_robots(string $rules): array {
		$groups = [];
		$agents = [];
		$in_rules = false;
		foreach (preg_split('/\R/', $rules) as $line) {
			$line = trim(preg_replace('/#.*$/', '', $line));
			if (!preg_match('/^([A-Za-z-]+)\s*:\s*(.*)$/', $line, $m)) {
				continue;
			}
			$field = strtolower($m[1]);
			if ($field === 'user-agent') {
				if ($in_rules) {
					$agents = [];
					$in_rules = false;
				}
				$agents[] = strtolower($m[2]);
				foreach ($agents as $agent) {
					$groups[$agent] = $groups[$agent] ?? [];
				}
			} elseif (in_array($field, ['allow', 'disallow'], true)) {
				$in_rules = true;
				foreach ($agents as $agent) {
					$groups[$agent][] = $field . ':' . $m[2];
				}
			}
		}

		return array_values(array_filter(self::ROBOTS, function ($robot) use ($groups) {
			$group = $groups[strtolower($robot)] ?? $groups['*'] ?? [];

			return in_array('disallow:/', $group, true) && !in_array('allow:/', $group, true);
		}));
	}

	/** Rules served at /robots.txt: the physical file, otherwise these settings, otherwise WordPress's. */
	public static function served_rules(): string {
		$file = self::physical_file();
		if ($file) {
			return (string) file_get_contents($file); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file
		}

		return (string) Settings::get('robots_txt');
	}

	/**
	 * Public root of the site, where the web server looks for robots.txt: the web/ folder of a Bedrock install
	 * (WordPress in web/wp/), otherwise the WordPress folder.
	 */
	public static function public_root(): string {
		$abspath = untrailingslashit(wp_normalize_path(ABSPATH));
		if (basename($abspath) === 'wp' && is_file(dirname($abspath) . '/wp-config.php')) {
			return dirname($abspath);
		}

		return $abspath;
	}

	/** Path of a real robots.txt file served instead of WordPress's, or null. */
	public static function physical_file(): ?string {
		$candidates = [self::public_root() . '/robots.txt'];
		if (!empty($_SERVER['DOCUMENT_ROOT'])) {
			$candidates[] = untrailingslashit(wp_normalize_path(sanitize_text_field(wp_unslash($_SERVER['DOCUMENT_ROOT'])))) . '/robots.txt';
		}
		foreach (array_unique($candidates) as $file) {
			if (is_file($file)) {
				return $file;
			}
		}

		return null;
	}
}
