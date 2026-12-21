<?php
/**
 * One-off import of the SEO title, description, noindex, nofollow and structured data type of each content
 * from Yoast SEO or Rank Math (their data stays in the database after they are deactivated).
 * Their data is only read, never changed; a field already set in Sobre SEO is not overwritten.
 * A title or description with a variable that cannot be replaced is skipped: the default applies.
 * Loaded only on the Content tab of the settings (to show the section) and when the import runs.
 */

namespace Sobre\SEO\Admin;

use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class Import {

	const ACTION = 'sobre_seo_import';

	/** Seconds of work per click: below the usual PHP time limit. */
	const TIME = 15;

	/** Source => [name, title key, description key, other keys]. */
	const SOURCES = [
		'yoast' => ['Yoast SEO', '_yoast_wpseo_title', '_yoast_wpseo_metadesc', ['_yoast_wpseo_meta-robots-noindex', '_yoast_wpseo_meta-robots-nofollow', '_yoast_wpseo_schema_page_type', '_yoast_wpseo_schema_article_type']],
		'rankmath' => ['Rank Math', 'rank_math_title', 'rank_math_description', ['rank_math_robots', 'rank_math_rich_snippet', 'rank_math_snippet_article_type']],
	];

	private static function keys(string $source): array {
		[, $title, $description, $others] = self::SOURCES[$source];

		return array_merge([$title, $description], $others);
	}

	/** Contents with data from this source, after a given post ID. */
	private static function query(string $source, int $from, ?int $limit): array {
		global $wpdb;
		$keys = self::keys($source);
		$in = implode(', ', array_fill(0, count($keys), '%s'));
		$sql = "SELECT DISTINCT m.post_id FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN ($in) AND m.meta_value <> '' AND p.post_type <> 'revision' AND m.post_id > %d ORDER BY m.post_id" . ($limit ? ' LIMIT %d' : '');
		$args = array_merge($keys, [$from], $limit ? [$limit] : []);

		return array_map('intval', $wpdb->get_col($wpdb->prepare($sql, $args))); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- placeholders built above, one-off admin action
	}

	/** Number of contents with data, per source found. */
	public static function sources(): array {
		$found = [];
		foreach (array_keys(self::SOURCES) as $source) {
			$count = count(self::query($source, 0, null));
			if ($count) {
				$found[$source] = $count;
			}
		}

		return $found;
	}

	/** Separator chosen in the source plugin. */
	private static function separator(string $source): string {
		if ($source === 'yoast') {
			$map = ['sc-dash' => '-', 'sc-ndash' => '–', 'sc-mdash' => '—', 'sc-colon' => ':', 'sc-middot' => '·', 'sc-bull' => '•', 'sc-star' => '*', 'sc-smstar' => '⋆', 'sc-pipe' => '|', 'sc-tilde' => '~', 'sc-laquo' => '«', 'sc-raquo' => '»', 'sc-lt' => '<', 'sc-gt' => '>'];
			$titles = (array) get_option('wpseo_titles');

			return $map[$titles['separator'] ?? ''] ?? '-';
		}
		$titles = (array) get_option('rank-math-options-titles');

		return trim((string) ($titles['title_separator'] ?? '')) ?: '-';
	}

	/** Text with its variables replaced, or null when one of them is unknown. */
	private static function replace(string $text, string $source, \WP_Post $post): ?string {
		$categories = get_the_category($post->ID);
		$values = [
			'title' => wp_strip_all_tags(get_the_title($post)),
			'sitename' => (string) get_bloginfo('name'),
			'sitedesc' => (string) get_bloginfo('description'),
			'sep' => self::separator($source),
			'excerpt' => wp_strip_all_tags($post->post_excerpt),
			'category' => $categories ? $categories[0]->name : '',
			'primary_category' => $categories ? $categories[0]->name : '',
			'page' => '',
		];
		$pattern = $source === 'yoast' ? '/%%([a-z_]+)%%/' : '/%([a-z_]+)%/';
		$unknown = false;
		$text = preg_replace_callback($pattern, function ($m) use ($values, &$unknown) {
			if (!array_key_exists($m[1], $values)) {
				$unknown = true;

				return '';
			}

			return $values[$m[1]];
		}, $text);
		if ($unknown) {
			return null;
		}

		// Separators left alone at the ends when a variable is empty (excerpt, page...)
		return trim(preg_replace('/\s+/', ' ', $text), " \t-–—|:·•*⋆~«»<>");
	}

	/** Structured data type of Sobre SEO matching the one chosen in the source, or ''. */
	private static function schema(string $source, int $post_id): string {
		if ($source === 'yoast') {
			$types = [get_post_meta($post_id, '_yoast_wpseo_schema_article_type', true), get_post_meta($post_id, '_yoast_wpseo_schema_page_type', true)];
		} else {
			$snippet = (string) get_post_meta($post_id, 'rank_math_rich_snippet', true);
			if ($snippet === 'off') {
				return 'none';
			}
			$types = [$snippet === 'article' ? get_post_meta($post_id, 'rank_math_snippet_article_type', true) : ''];
		}
		foreach ($types as $type) {
			if ($type === 'None') {
				return 'none';
			}
			if ($type !== '' && in_array($type, Settings::CONTENT_TYPES, true)) {
				return (string) $type;
			}
		}

		return '';
	}

	/** Import from a post ID on, for TIME seconds at most. Returns the counts and the next post ID (0 when done). */
	public static function run(string $source, int $from): array {
		[, $title_key, $description_key] = self::SOURCES[$source];
		$counts = ['contents' => 0, 'fields' => 0, 'skipped' => 0];
		$start = microtime(true);
		$next = 0;
		while ($ids = self::query($source, $from, 100)) {
			foreach ($ids as $id) {
				$post = get_post($id);
				$from = $id;
				if (!$post) {
					continue;
				}
				if ($source === 'yoast') {
					$noindex = get_post_meta($id, '_yoast_wpseo_meta-robots-noindex', true) === '1';
					$nofollow = get_post_meta($id, '_yoast_wpseo_meta-robots-nofollow', true) === '1';
				} else {
					$robots = (array) get_post_meta($id, 'rank_math_robots', true);
					$noindex = in_array('noindex', $robots, true);
					$nofollow = in_array('nofollow', $robots, true);
				}
				$values = [
					MetaBox::TITLE => (string) get_post_meta($id, $title_key, true),
					MetaBox::DESCRIPTION => (string) get_post_meta($id, $description_key, true),
					MetaBox::NOINDEX => $noindex ? '1' : '',
					MetaBox::NOFOLLOW => $nofollow ? '1' : '',
					MetaBox::SCHEMA => self::schema($source, $id),
				];
				$changed = false;
				foreach ($values as $key => $value) {
					if ($value === '' || metadata_exists('post', $id, $key)) {
						continue;
					}
					if (in_array($key, [MetaBox::TITLE, MetaBox::DESCRIPTION], true)) {
						$value = self::replace($value, $source, $post);
						if ($value === null) {
							$counts['skipped']++;
							continue;
						}
						$value = $key === MetaBox::TITLE ? sanitize_text_field($value) : sanitize_textarea_field($value);
						if ($value === '') {
							continue;
						}
					}
					update_post_meta($id, $key, $value);
					$counts['fields']++;
					$changed = true;
				}
				$counts['contents'] += $changed ? 1 : 0;
			}
			if (microtime(true) - $start > self::TIME) {
				$next = self::query($source, $from, 1) ? $from : 0;
				break;
			}
		}

		return $counts + ['next' => $next];
	}

	/** Section of the Content tab: one button per source found, and the report of the last run. */
	public static function render(): void {
		$sources = self::sources();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- report of a redirect, integers only
		$report = isset($_GET['sobre-seo-import']) ? array_map('absint', wp_unslash((array) $_GET['sobre-seo-import'])) : null;
		$report_source = sanitize_key(wp_unslash($_GET['sobre-seo-source'] ?? ''));
		// phpcs:enable
		?>
		<div class="postbox">
		<div class="postbox-header"><h2 class="hndle is-non-sortable"><?php esc_html_e('Import from another SEO plugin', 'sobre-seo'); ?></h2></div>
		<div class="inside">
		<?php if ($report) : ?>
			<div class="notice <?php echo esc_attr(empty($report['next']) ? 'notice-success' : 'notice-warning'); ?> inline"><p>
				<?php
				/* translators: 1: number of contents, 2: number of fields */
				printf(esc_html__('%1$d contents updated, %2$d fields imported.', 'sobre-seo'), (int) ($report['contents'] ?? 0), (int) ($report['fields'] ?? 0));
				if (!empty($report['skipped'])) {
					echo ' ';
					/* translators: %d: number of fields */
					printf(esc_html__('%d titles or descriptions skipped: they use a variable that cannot be replaced, the default applies.', 'sobre-seo'), (int) $report['skipped']);
				}
				if (!empty($report['next'])) {
					echo ' ';
					esc_html_e('Some contents are left: click "Continue the import".', 'sobre-seo');
				}
				?>
			</p></div>
		<?php endif; ?>
		<p><?php esc_html_e('Takes the SEO title, meta description, noindex, nofollow and structured data type of each content. The data of the other plugin is only read, never changed, and fields already set in Sobre SEO are kept. The general settings are not imported: set them in these tabs.', 'sobre-seo'); ?></p>
		<?php if (!$sources && !($report['next'] ?? 0)) : ?>
			<p><em><?php esc_html_e('No data from Yoast SEO or Rank Math in the database: nothing to import. If one of them is used on this site, the button will appear here, even once it is deactivated.', 'sobre-seo'); ?></em></p>
		<?php endif; ?>
		<?php foreach (self::SOURCES as $source => [$name]) : ?>
			<?php
			$next = $report && $report_source === $source ? (int) ($report['next'] ?? 0) : 0;
			if (!isset($sources[$source]) && !$next) {
				continue;
			}
			?>
			<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
				<input type="hidden" name="source" value="<?php echo esc_attr($source); ?>">
				<input type="hidden" name="from" value="<?php echo esc_attr((string) $next); ?>">
				<?php wp_nonce_field(self::ACTION); ?>
				<p>
					<?php
					$label = $next
						? __('Continue the import', 'sobre-seo')
						/* translators: 1: plugin name, 2: number of contents */
						: sprintf(_n('Import from %1$s (%2$d content)', 'Import from %1$s (%2$d contents)', $sources[$source], 'sobre-seo'), $name, $sources[$source]);
					submit_button($label, 'secondary', 'submit', false);
					?>
				</p>
			</form>
		<?php endforeach; ?>
		</div>
		</div>
		<?php
	}

	public static function handle(): void {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You are not allowed to do this.', 'sobre-seo'), 403);
		}
		check_admin_referer(self::ACTION);
		$source = sanitize_key(wp_unslash($_POST['source'] ?? ''));
		if (!isset(self::SOURCES[$source])) {
			wp_die(esc_html__('You are not allowed to do this.', 'sobre-seo'), 400);
		}
		$report = self::run($source, absint(wp_unslash($_POST['from'] ?? 0)));
		wp_safe_redirect(add_query_arg(['sobre-seo-import' => $report, 'sobre-seo-source' => $source], admin_url('options-general.php?page=' . SettingsPage::PAGE . '&tab=content')));
		exit;
	}
}
