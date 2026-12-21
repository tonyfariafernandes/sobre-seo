<?php
/**
 * Recommendations column of the settings page: a few WordPress settings worth checking on any site.
 * Each one is checked by reading an option already loaded (no request, no scan of the contents);
 * those that cannot be checked simply are shown as advice.
 * Native layout of the edit screens (#poststuff, postbox): no CSS of its own.
 */

namespace Sobre\SEO\Admin;

use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class Recommendations {

	/** [label, status: ok, todo or advice, explanation, link]. */
	public static function items(): array {
		$settings = admin_url('options-general.php?page=' . SettingsPage::PAGE);
		$category = get_term((int) get_option('default_category'), 'category');
		$demo = get_page_by_path('hello-world', OBJECT, 'post') ?: get_page_by_path('bonjour-tout-le-monde', OBJECT, 'post');
		$sample = get_page_by_path('sample-page', OBJECT, 'page') ?: get_page_by_path('page-d-exemple', OBJECT, 'page');

		return [
			[
				__('Search engines allowed', 'sobre-seo'),
				get_option('blog_public') ? 'ok' : 'todo',
				__('"Discourage search engines" must stay unchecked once the site is online.', 'sobre-seo'),
				admin_url('options-reading.php'),
			],
			[
				__('Secure address (HTTPS)', 'sobre-seo'),
				wp_is_using_https() ? 'ok' : 'todo',
				__('Browsers mark sites without HTTPS as not secure, and Google prefers secure pages.', 'sobre-seo'),
				admin_url('options-general.php'),
			],
			[
				__('Readable permalinks', 'sobre-seo'),
				strpos((string) get_option('permalink_structure'), '%postname%') !== false ? 'ok' : 'todo',
				__('Addresses made of words (/my-page/) rather than numbers (?p=123): choose "Post name".', 'sobre-seo'),
				admin_url('options-permalink.php'),
			],
			[
				__('Site icon (favicon)', 'sobre-seo'),
				has_site_icon() ? 'ok' : 'todo',
				__('Shown in browser tabs and next to the site in Google results on mobile.', 'sobre-seo'),
				admin_url('options-general.php'),
			],
			[
				__('Tagline', 'sobre-seo'),
				trim((string) get_option('blogdescription')) !== '' ? 'ok' : 'todo',
				__('A short sentence saying what you do: used when a page has no description of its own.', 'sobre-seo'),
				admin_url('options-general.php'),
			],
			[
				__('Pings and trackbacks off', 'sobre-seo'),
				get_option('default_ping_status') === 'closed' && !get_option('default_pingback_flag') ? 'ok' : 'todo',
				__('They are mostly used to send spam. Uncheck the first two boxes of the Discussion settings.', 'sobre-seo'),
				admin_url('options-discussion.php'),
			],
			[
				__('Comments', 'sobre-seo'),
				get_option('default_comment_status') === 'closed' ? 'ok' : 'advice',
				__('Turn them off if you do not need them: fewer spam and fewer empty comment areas.', 'sobre-seo'),
				admin_url('options-discussion.php'),
			],
			[
				__('Default category renamed', 'sobre-seo'),
				$category instanceof \WP_Term && in_array($category->slug, ['uncategorized', 'non-classe'], true) ? 'todo' : 'ok',
				__('"Uncategorized" appears in addresses and breadcrumb trails: give it a real name.', 'sobre-seo'),
				admin_url('edit-tags.php?taxonomy=category'),
			],
			[
				__('Example contents deleted', 'sobre-seo'),
				($demo && $demo->post_status === 'publish') || ($sample && $sample->post_status === 'publish') ? 'todo' : 'ok',
				__('The "Hello world!" post and the sample page created with WordPress.', 'sobre-seo'),
				admin_url('edit.php'),
			],
			[
				__('Default sharing image', 'sobre-seo'),
				Settings::get('default_image') !== '' ? 'ok' : 'todo',
				__('Shown on social networks for the contents without a featured image.', 'sobre-seo'),
				$settings . '&tab=content',
			],
			[
				__('Google Search Console and Bing', 'sobre-seo'),
				'advice',
				__('Add the site to both tools to see its searches and errors, and send them the sitemap.', 'sobre-seo'),
				$settings . '&tab=content',
			],
			[
				__('Alternative text of images', 'sobre-seo'),
				'advice',
				__('Describe each meaningful image in a few words: for visually impaired visitors and for image search.', 'sobre-seo'),
				admin_url('upload.php'),
			],
		];
	}

	public static function render(): void {
		$items = self::items();
		$checked = array_filter($items, function ($item) {
			return $item[1] !== 'advice';
		});
		$done = array_filter($checked, function ($item) {
			return $item[1] === 'ok';
		});
		$icons = ['ok' => 'dashicons-yes-alt', 'todo' => 'dashicons-warning', 'advice' => 'dashicons-lightbulb'];
		$states = ['ok' => __('Done', 'sobre-seo'), 'todo' => __('To do', 'sobre-seo'), 'advice' => __('Advice', 'sobre-seo')];
		?>
		<div class="postbox">
			<div class="postbox-header"><h2 class="hndle is-non-sortable"><?php esc_html_e('Recommendations', 'sobre-seo'); ?></h2></div>
			<div class="inside">
				<p>
					<?php
					/* translators: 1: number of points done, 2: number of points checked */
					printf(esc_html__('%1$d of %2$d points done.', 'sobre-seo'), count($done), count($checked));
					?>
				</p>
				<?php foreach ($items as [$label, $status, $help, $url]) : ?>
					<p>
						<span class="dashicons <?php echo esc_attr($icons[$status]); ?>" aria-hidden="true"></span>
						<a href="<?php echo esc_url($url); ?>"><strong><?php echo esc_html($label); ?></strong></a>
						<span class="screen-reader-text">(<?php echo esc_html($states[$status]); ?>)</span><br>
						<span class="description"><?php echo esc_html($help); ?></span>
					</p>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
