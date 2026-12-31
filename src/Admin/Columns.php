<?php
/**
 * "Sobre SEO" column in the content lists: length of the SEO title and description, and noindex. Plain text, no script.
 */

namespace Sobre\SEO\Admin;

use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class Columns {

	public function __construct() {
		// Late on init: the post types of other plugins are registered by then
		add_action('init', function () {
			foreach (Settings::post_types() as $type) {
				add_filter('manage_' . $type . '_posts_columns', [$this, 'add']);
				add_action('manage_' . $type . '_posts_custom_column', [$this, 'render'], 10, 2);
			}
		}, 20);
	}

	public function add(array $columns): array {
		$columns['sobre_seo'] = __('Sobre SEO', 'sobre-seo');

		return $columns;
	}

	public function render(string $column, int $post_id): void {
		if ($column !== 'sobre_seo') {
			return;
		}

		$lines = [];
		foreach ([MetaBox::TITLE => __('Title', 'sobre-seo'), MetaBox::DESCRIPTION => __('Description', 'sobre-seo')] as $key => $label) {
			$value = (string) get_post_meta($post_id, $key, true);
			$lines[] = $value === ''
				/* translators: %s: "Title" or "Description" */
				? sprintf(__('%s: default', 'sobre-seo'), $label)
				/* translators: 1: "Title" or "Description", 2: number of characters */
				: sprintf(__('%1$s: %2$d chars', 'sobre-seo'), $label, mb_strlen($value));
		}
		if (get_post_meta($post_id, MetaBox::NOINDEX, true) === '1') {
			$lines[] = __('noindex', 'sobre-seo');
		}

		echo implode('<br>', array_map('esc_html', $lines));
	}
}
