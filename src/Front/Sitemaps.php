<?php
/**
 * WordPress sitemap kept consistent with the indexing settings: contents set to noindex, and the author and
 * taxonomy archives kept out of search engines, are not listed in it.
 */

namespace Sobre\SEO\Front;

use Sobre\SEO\Admin\MetaBox;
use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class Sitemaps {

	public function __construct() {
		add_filter('wp_sitemaps_posts_query_args', [$this, 'posts']);
		add_filter('wp_sitemaps_post_types', [$this, 'post_types']);
		add_filter('wp_sitemaps_add_provider', [$this, 'provider'], 10, 2);
		add_filter('wp_sitemaps_taxonomies', [$this, 'taxonomies']);
	}

	public function posts(array $args): array {
		$args['meta_query'] = [['key' => MetaBox::NOINDEX, 'compare' => 'NOT EXISTS']]; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query

		return $args;
	}

	/** Internal documents and contents without a page of their own are not listed. */
	public function post_types(array $types): array {
		return array_diff_key($types, array_flip(Settings::excluded_post_types()));
	}

	public function provider($provider, string $name) {
		return $name === 'users' && Settings::get('noindex_author') ? false : $provider;
	}

	public function taxonomies(array $taxonomies): array {
		$hidden = (array) Settings::get('noindex_taxonomies');
		if (Settings::get('noindex_category')) {
			$hidden[] = 'category';
		}
		if (Settings::get('noindex_tag')) {
			$hidden[] = 'post_tag';
		}

		return array_diff_key($taxonomies, array_flip($hidden));
	}
}
