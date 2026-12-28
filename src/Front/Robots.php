<?php
/**
 * Robots meta tag: noindex / nofollow per content, and noindex for search results and the selected archives
 * (their links are still followed). A site that discourages search engines keeps WordPress's own rule.
 */

namespace Sobre\SEO\Front;

use Sobre\SEO\Admin\MetaBox;
use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class Robots {

	public function __construct() {
		add_filter('wp_robots', [$this, 'robots'], 20);
	}

	public function robots(array $robots): array {
		if (!get_option('blog_public')) {
			return $robots;
		}

		if (is_singular()) {
			$id = get_queried_object_id();
			// Internal documents (processing agreements, data breach reports...): never indexed, whatever their box says
			if (in_array(get_post_type($id), Settings::excluded_post_types(), true)) {
				$robots['noindex'] = true;
				$robots['nofollow'] = true;
				unset($robots['max-image-preview']);

				return $robots;
			}
			if (get_post_meta($id, MetaBox::NOINDEX, true) === '1') {
				$robots['noindex'] = true;
				unset($robots['max-image-preview']);
			}
			if (get_post_meta($id, MetaBox::NOFOLLOW, true) === '1') {
				$robots['nofollow'] = true;
			}

			return $robots;
		}

		$noindex = (is_search() && Settings::get('noindex_search'))
			|| (is_date() && Settings::get('noindex_date'))
			|| (is_author() && Settings::get('noindex_author'))
			|| (is_category() && Settings::get('noindex_category'))
			|| (is_tag() && Settings::get('noindex_tag'))
			|| (is_tax() && in_array(get_queried_object()->taxonomy ?? '', (array) Settings::get('noindex_taxonomies'), true));

		if ($noindex) {
			$robots['noindex'] = true;
			$robots['follow'] = true;
			unset($robots['max-image-preview']);
		}

		return $robots;
	}
}
