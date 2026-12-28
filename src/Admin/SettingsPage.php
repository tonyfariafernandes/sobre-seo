<?php
/**
 * Settings > Sobre SEO, in tabs without JavaScript (native nav-tab links). Each tab saves only its own values.
 */

namespace Sobre\SEO\Admin;

use Sobre\SEO\Front\RobotsTxt;
use Sobre\SEO\IndexNow;
use Sobre\SEO\Plugin;
use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class SettingsPage {

	const PAGE = 'sobre-seo';
	const GROUP = 'sobre_seo';
	const REGENERATE = 'sobre_seo_indexnow_regenerate';

	public function __construct() {
		add_action('admin_menu', [$this, 'menu']);
		add_action('admin_init', [$this, 'register']);
		add_action('admin_post_' . self::REGENERATE, [$this, 'regenerate_key']);
		add_action('admin_post_' . Import::ACTION, [Import::class, 'handle']);
		add_action('admin_post_' . Transfer::EXPORT, [Transfer::class, 'export']);
		add_action('admin_post_' . Transfer::IMPORT, [Transfer::class, 'import']);
		add_filter('plugin_action_links_' . plugin_basename(SOBRE_SEO_FILE), [$this, 'action_link']);
		add_action('admin_notices', [$this, 'conflict_notice']);
		add_action('admin_notices', [$this, 'hidden_site_notice']);
	}

	public function menu(): void {
		add_options_page(__('Sobre SEO', 'sobre-seo'), __('Sobre SEO', 'sobre-seo'), 'manage_options', self::PAGE, [$this, 'render']);
	}

	public function register(): void {
		register_setting(self::GROUP, Settings::OPTION, ['type' => 'array', 'sanitize_callback' => [Settings::class, 'sanitize'], 'show_in_rest' => false]);
	}

	public function action_link(array $links): array {
		array_unshift($links, sprintf('<a href="%s">%s</a>', esc_url(admin_url('options-general.php?page=' . self::PAGE)), esc_html__('Settings', 'sobre-seo')));

		return $links;
	}

	/** Another SEO plugin writes the tags: say so on the Plugins screen and on this page. */
	public function conflict_notice(): void {
		$other = Plugin::other_seo_plugin();
		$screen = get_current_screen();
		if (!$other || !$screen || !in_array($screen->id, ['plugins', 'settings_page_' . self::PAGE], true) || !current_user_can('manage_options')) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			/* translators: %s: name of the other SEO plugin */
			esc_html(sprintf(__('%s is active: Sobre SEO writes no title, description, robots, sharing tags, structured data or robots.txt, to avoid duplicates. Only the clean-up, the attachment redirect and IndexNow keep working.', 'sobre-seo'), $other))
		);
	}

	/** The site asks search engines not to index it (Settings > Reading): a warning on every admin screen. */
	public function hidden_site_notice(): void {
		if (!current_user_can('manage_options')) {
			return;
		}
		if (get_option('blog_public')) {
			$this->hidden_home_notice();

			return;
		}
		printf(
			'<div class="notice notice-error"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
			esc_html__('Search engines are asked not to index this site.', 'sobre-seo'),
			esc_html__('Every page has a noindex tag and robots.txt blocks everything: the site cannot appear in search results.', 'sobre-seo'),
			esc_url(admin_url('options-reading.php')),
			esc_html__('Change it in Settings > Reading', 'sobre-seo')
		);
	}

	/** The home page or the posts page is set to noindex in its SEO box. */
	private function hidden_home_notice(): void {
		if (Plugin::other_seo_plugin()) {
			return;
		}
		foreach (['page_on_front', 'page_for_posts'] as $option) {
			$id = (int) get_option($option);
			if ($id && get_post_meta($id, MetaBox::NOINDEX, true) === '1') {
				printf(
					'<div class="notice notice-error"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
					esc_html__('A key page is hidden from search engines.', 'sobre-seo'),
					/* translators: %s: page title */
					esc_html(sprintf(__('"%s" is set to noindex in its Sobre SEO box.', 'sobre-seo'), get_the_title($id))),
					esc_url((string) get_edit_post_link($id)),
					esc_html__('Edit the page', 'sobre-seo')
				);
			}
		}
	}

	private function tabs(): array {
		return [
			'content' => __('Content', 'sobre-seo'),
			'schema' => __('Structured data', 'sobre-seo'),
			'indexing' => __('Indexing', 'sobre-seo'),
			'cleanup' => __('Clean-up', 'sobre-seo'),
			'robots' => __('robots.txt', 'sobre-seo'),
		];
	}

	public function render(): void {
		if (!current_user_can('manage_options')) {
			return;
		}
		$tabs = $this->tabs();
		$tab = sanitize_key(wp_unslash($_GET['tab'] ?? 'content')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset($tabs[$tab]) ? $tab : 'content';
		$s = Settings::all();
		?>
		<div class="wrap">
			<h1><?php esc_html_e('Sobre SEO', 'sobre-seo'); ?></h1>
			<p class="description">
				<?php
				/* translators: %s: link to the author's site */
				printf(esc_html__('Lightweight SEO, nothing more, by %s.', 'sobre-seo'), '<a href="https://adoptunsite.fr/" target="_blank" rel="noopener">Adopt\'un site</a>');
				?>
			</p>
			<?php if (isset($_GET['sobre-seo-key'])) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e('A new IndexNow key has been created.', 'sobre-seo'); ?></p></div>
			<?php endif; ?>
			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e('Settings sections', 'sobre-seo'); ?>">
				<?php foreach ($tabs as $key => $label) : ?>
					<a href="<?php echo esc_url(admin_url('options-general.php?page=' . self::PAGE . '&tab=' . $key)); ?>" class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
				<?php endforeach; ?>
			</nav>
			<div id="poststuff">
				<div id="post-body" class="metabox-holder columns-2">
					<div id="post-body-content">
						<form method="post" action="options.php">
							<?php settings_fields(self::GROUP); ?>
							<input type="hidden" name="<?php echo esc_attr(Settings::OPTION . '[_tab]'); ?>" value="<?php echo esc_attr($tab); ?>">
							<table class="form-table" role="presentation">
								<?php $this->{'tab_' . $tab}($s); ?>
							</table>
							<?php submit_button(); ?>
						</form>
						<?php
						if ($tab === 'indexing' && $s['indexnow'] && !IndexNow::handled_elsewhere()) {
							$this->indexnow_key();
						}
						if ($tab === 'content') {
							Import::render();
							Transfer::render();
						}
						?>
					</div>
					<div id="postbox-container-1" class="postbox-container">
						<?php Recommendations::render(); ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/** Field name inside the option. */
	private static function name(string $key, bool $multiple = false): string {
		return Settings::OPTION . '[' . $key . ']' . ($multiple ? '[]' : '');
	}

	/** A checkbox in its own paragraph (native spacing), with an optional help line and an example address. */
	private function checkbox(string $key, string $label, ?string $help = null, ?string $example = null): void {
		?>
		<p>
			<label><input type="checkbox" name="<?php echo esc_attr(self::name($key)); ?>" value="1" <?php checked(!empty(Settings::get($key))); ?>> <?php echo esc_html($label); ?></label>
			<?php if ($help) : ?>
				<br><span class="description"><?php echo esc_html($help); ?></span>
			<?php endif; ?>
			<?php if ($example) : ?>
				<br><span class="description">
					<?php
					/* translators: %s: example address on this site */
					printf(esc_html__('Example: %s', 'sobre-seo'), '<code>' . esc_html($example) . '</code>');
					?>
				</span>
			<?php endif; ?>
		</p>
		<?php
	}

	private function post_type_list(string $key, array $selected): void {
		foreach (array_map('get_post_type_object', Settings::public_post_types()) as $type) {
			?>
			<label><input type="checkbox" name="<?php echo esc_attr(self::name($key, true)); ?>" value="<?php echo esc_attr($type->name); ?>" <?php checked(in_array($type->name, $selected, true)); ?>> <?php echo esc_html($type->labels->name); ?></label><br>
			<?php
		}
		$this->excluded_note();
	}

	/** Public post types kept out of search engines automatically, said once under the lists of post types. */
	private function excluded_note(): void {
		$names = array_map(fn($type) => get_post_type_object($type)->labels->name, Settings::excluded_post_types());
		if ($names) {
			/* translators: %s: names of the content types, separated by commas */
			echo '<p class="description">' . esc_html(sprintf(__('Kept out of search engines and the sitemap automatically (internal documents or contents without a page of their own): %s.', 'sobre-seo'), implode(', ', $names))) . '</p>';
		}
	}

	private function tab_content(array $s): void {
		?>
		<tr>
			<th scope="row"><?php esc_html_e('SEO box on', 'sobre-seo'); ?></th>
			<td>
				<?php $this->post_type_list('post_types', $s['post_types']); ?>
				<p class="description"><?php esc_html_e('None checked: every public post type.', 'sobre-seo'); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e('Page title', 'sobre-seo'); ?></th>
			<td><?php $this->checkbox('title_site_name', __('Add the site name after the title', 'sobre-seo'), __('Not added to a custom SEO title, which is used as written.', 'sobre-seo')); ?></td>
		</tr>
		<tr>
			<th scope="row"><label for="sobre-seo-image"><?php esc_html_e('Default sharing image', 'sobre-seo'); ?></label></th>
			<td>
				<input type="url" id="sobre-seo-image" class="regular-text" name="<?php echo esc_attr(self::name('default_image')); ?>" value="<?php echo esc_attr($s['default_image']); ?>" placeholder="https://">
				<p class="description"><?php esc_html_e('Shown on social networks when a content has no featured image. Paste the URL of an image from the media library (ideally 1200 × 630 pixels).', 'sobre-seo'); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="sobre-seo-verification"><?php esc_html_e('Site verification', 'sobre-seo'); ?></label></th>
			<td>
				<p><?php esc_html_e('To prove to Google, Bing... that the site is yours, so that you can follow it in their tools. Only needed if the site is not already verified through its domain name (DNS).', 'sobre-seo'); ?></p>
				<ol>
					<li><?php esc_html_e('Google Search Console: add a property of the "URL prefix" type, then choose the "HTML tag" method.', 'sobre-seo'); ?></li>
					<li><?php esc_html_e('Bing Webmaster Tools: add the site, then choose the "HTML Meta Tag" method.', 'sobre-seo'); ?></li>
					<li><?php esc_html_e('Copy the tag given, which starts with <meta, paste it below (one per line), save, then click "Verify" in the tool.', 'sobre-seo'); ?></li>
				</ol>
				<?php
				$lines = [];
				foreach ((array) $s['verification'] as $name => $code) {
					$lines[] = '<meta name="' . $name . '" content="' . $code . '" />';
				}
				?>
				<textarea id="sobre-seo-verification" class="large-text code" rows="3" spellcheck="false" name="<?php echo esc_attr(self::name('verification')); ?>" placeholder="<?php echo esc_attr('<meta name="google-site-verification" content="..." />'); ?>"><?php echo esc_textarea(implode("\n", $lines)); ?></textarea>
				<p class="description">
					<?php
					/* translators: %s: names of the tools */
					printf(esc_html__('Recognized tags: %s. Nothing else is added to the site: the plugin only keeps the code of these tags and writes them again itself, on the home page.', 'sobre-seo'), esc_html(implode(', ', Settings::VERIFICATION_TOOLS)));
					?>
				</p>
				<?php if ($s['verification']) : ?>
					<p>
						<?php
						/* translators: %s: names of the tools */
						printf(esc_html__('Active: %s.', 'sobre-seo'), '<strong>' . esc_html(implode(', ', array_intersect_key(Settings::VERIFICATION_TOOLS, (array) $s['verification']))) . '</strong>');
						?>
					</p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	private function tab_schema(array $s): void {
		$labels = [
			'Organization' => __('Organization', 'sobre-seo'),
			'Person' => __('Person', 'sobre-seo'),
			'LocalBusiness' => __('Local business', 'sobre-seo'),
		];
		$content_types = Settings::content_type_labels();
		?>
		<tr>
			<th scope="row"><?php esc_html_e('Structured data', 'sobre-seo'); ?></th>
			<td><?php $this->checkbox('schema', __('Add structured data (JSON-LD) to the pages', 'sobre-seo'), __('Helps search engines understand who publishes the site and what each page is. Not a ranking factor.', 'sobre-seo')); ?></td>
		</tr>
		<tr>
			<th scope="row"><label for="sobre-seo-schema-type"><?php esc_html_e('Published by', 'sobre-seo'); ?></label></th>
			<td>
				<select id="sobre-seo-schema-type" name="<?php echo esc_attr(self::name('schema_type')); ?>">
					<?php foreach ($labels as $value => $label) : ?>
						<option value="<?php echo esc_attr($value); ?>" <?php selected($s['schema_type'], $value); ?>><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="sobre-seo-schema-name"><?php esc_html_e('Name', 'sobre-seo'); ?></label></th>
			<td><input type="text" id="sobre-seo-schema-name" class="regular-text" name="<?php echo esc_attr(self::name('schema_name')); ?>" value="<?php echo esc_attr($s['schema_name']); ?>" placeholder="<?php echo esc_attr(get_bloginfo('name')); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="sobre-seo-schema-logo"><?php esc_html_e('Logo or photo', 'sobre-seo'); ?></label></th>
			<td>
				<input type="url" id="sobre-seo-schema-logo" class="regular-text" name="<?php echo esc_attr(self::name('schema_logo')); ?>" value="<?php echo esc_attr($s['schema_logo']); ?>" placeholder="https://">
				<p class="description"><?php esc_html_e('Empty: the logo of the theme, or the site icon.', 'sobre-seo'); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="sobre-seo-schema-same-as"><?php esc_html_e('Public profiles', 'sobre-seo'); ?></label></th>
			<td>
				<textarea id="sobre-seo-schema-same-as" class="large-text" rows="3" name="<?php echo esc_attr(self::name('schema_same_as')); ?>" placeholder="https://www.linkedin.com/..."><?php echo esc_textarea($s['schema_same_as']); ?></textarea>
				<p class="description"><?php esc_html_e('One address per line: social networks, directory listings, Google Business Profile...', 'sobre-seo'); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e('Local business', 'sobre-seo'); ?></th>
			<td>
				<p><?php esc_html_e('Used only when the site is published by a local business.', 'sobre-seo'); ?></p>
				<p>
					<label for="sobre-seo-business-type"><?php esc_html_e('Type', 'sobre-seo'); ?></label><br>
					<select id="sobre-seo-business-type" name="<?php echo esc_attr(self::name('schema_business_type')); ?>">
						<?php foreach (Settings::BUSINESS_TYPES as $type) : ?>
							<option value="<?php echo esc_attr($type); ?>" <?php selected($s['schema_business_type'], $type); ?>><?php echo esc_html($type); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label for="sobre-seo-street"><?php esc_html_e('Street address', 'sobre-seo'); ?></label><br>
					<input type="text" id="sobre-seo-street" class="regular-text" name="<?php echo esc_attr(self::name('schema_street')); ?>" value="<?php echo esc_attr($s['schema_street']); ?>">
				</p>
				<p>
					<label for="sobre-seo-postal-code"><?php esc_html_e('Postal code', 'sobre-seo'); ?></label><br>
					<input type="text" id="sobre-seo-postal-code" class="small-text" name="<?php echo esc_attr(self::name('schema_postal_code')); ?>" value="<?php echo esc_attr($s['schema_postal_code']); ?>">
				</p>
				<p>
					<label for="sobre-seo-city"><?php esc_html_e('City', 'sobre-seo'); ?></label><br>
					<input type="text" id="sobre-seo-city" class="regular-text" name="<?php echo esc_attr(self::name('schema_city')); ?>" value="<?php echo esc_attr($s['schema_city']); ?>">
				</p>
				<p>
					<label for="sobre-seo-country"><?php esc_html_e('Country code', 'sobre-seo'); ?></label><br>
					<input type="text" id="sobre-seo-country" class="small-text" maxlength="2" name="<?php echo esc_attr(self::name('schema_country')); ?>" value="<?php echo esc_attr($s['schema_country']); ?>" placeholder="FR">
				</p>
				<p>
					<label for="sobre-seo-phone"><?php esc_html_e('Phone', 'sobre-seo'); ?></label><br>
					<input type="tel" id="sobre-seo-phone" class="regular-text" name="<?php echo esc_attr(self::name('schema_phone')); ?>" value="<?php echo esc_attr($s['schema_phone']); ?>">
				</p>
				<p>
					<label for="sobre-seo-hours"><?php esc_html_e('Opening hours', 'sobre-seo'); ?></label><br>
					<textarea id="sobre-seo-hours" class="regular-text" rows="3" name="<?php echo esc_attr(self::name('schema_hours')); ?>" placeholder="Mo-Fr 09:00-18:00"><?php echo esc_textarea($s['schema_hours']); ?></textarea><br>
					<span class="description"><?php esc_html_e('One line per period: Mo-Fr 09:00-12:00, 14:00-18:00 then Sa 09:00-12:00 (Mo Tu We Th Fr Sa Su). Lines in another format are ignored.', 'sobre-seo'); ?></span>
				</p>
				<p>
					<label for="sobre-seo-latitude"><?php esc_html_e('Geographic coordinates', 'sobre-seo'); ?></label><br>
					<input type="text" id="sobre-seo-latitude" class="small-text" inputmode="decimal" name="<?php echo esc_attr(self::name('schema_latitude')); ?>" value="<?php echo esc_attr($s['schema_latitude']); ?>" placeholder="47.1789" aria-label="<?php esc_attr_e('Latitude', 'sobre-seo'); ?>">
					<input type="text" class="small-text" inputmode="decimal" name="<?php echo esc_attr(self::name('schema_longitude')); ?>" value="<?php echo esc_attr($s['schema_longitude']); ?>" placeholder="-1.6236" aria-label="<?php esc_attr_e('Longitude', 'sobre-seo'); ?>"><br>
					<span class="description"><?php esc_html_e('Latitude and longitude: in Google Maps, right-click on the place and click the numbers to copy them.', 'sobre-seo'); ?></span>
				</p>
				<p>
					<label for="sobre-seo-area"><?php esc_html_e('Area served', 'sobre-seo'); ?></label><br>
					<input type="text" id="sobre-seo-area" class="regular-text" name="<?php echo esc_attr(self::name('schema_area_served')); ?>" value="<?php echo esc_attr($s['schema_area_served']); ?>"><br>
					<span class="description"><?php esc_html_e('Towns, department or region where you work, separated by commas. Only places you really serve.', 'sobre-seo'); ?></span>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e('Type of each content', 'sobre-seo'); ?></th>
			<td>
				<?php foreach (array_map('get_post_type_object', Settings::public_post_types()) as $type) : ?>
					<?php
					$current = $s['schema_post_types'][$type->name] ?? '';
					?>
					<p>
						<label for="sobre-seo-type-<?php echo esc_attr($type->name); ?>"><?php echo esc_html($type->labels->name); ?></label><br>
						<select id="sobre-seo-type-<?php echo esc_attr($type->name); ?>" name="<?php echo esc_attr(Settings::OPTION . '[schema_post_types][' . $type->name . ']'); ?>">
							<?php foreach ($content_types as $value => $label) : ?>
								<option value="<?php echo esc_attr($value); ?>" <?php selected($current, $value); ?>><?php echo esc_html($label); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				<?php endforeach; ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e('Added when relevant', 'sobre-seo'); ?></th>
			<td>
				<?php
				$this->checkbox('schema_breadcrumbs', __('Breadcrumb trail (BreadcrumbList)', 'sobre-seo'), __('Home, parent pages or category, then the page. Turn it on only if your theme shows a breadcrumb trail: Google asks not to mark up what visitors cannot see.', 'sobre-seo'));
				$this->checkbox('schema_faq', __('FAQ (FAQPage), detected in the content', 'sobre-seo'), __('From at least two Details blocks: the question in the summary, the answer inside. Google no longer shows FAQ results since 7 May 2026, but the markup stays valid and describes questions visible on the page.', 'sobre-seo'));
				?>
			</td>
		</tr>
		<?php
	}

	private function tab_indexing(array $s): void {
		?>
		<tr>
			<th scope="row"><?php esc_html_e('Hide from search engines', 'sobre-seo'); ?></th>
			<td>
				<p><?php esc_html_e('These pages are not indexed, but their links are still followed. They are generated by WordPress, rarely useful in search results, and often duplicate your contents.', 'sobre-seo'); ?></p>
				<?php
				$home = untrailingslashit(home_url());
				$this->checkbox('noindex_search', __('Search results of the site', 'sobre-seo'), __('Anyone can create such pages by typing a search: they can be used to fill search engines with spam.', 'sobre-seo'), $home . '/?s=example');
				$this->checkbox('noindex_date', __('Date archives', 'sobre-seo'), __('WordPress creates a page for each year, month and day with posts: they duplicate the blog and waste the time search engines spend on the site.', 'sobre-seo'), $home . '/' . gmdate('Y/m/d') . '/');
				$this->checkbox('noindex_author', __('Author archives', 'sobre-seo'), __('Useful on a site with several authors; on a one-author site, they duplicate the blog.', 'sobre-seo'), $home . '/author/admin/');
				$this->checkbox('noindex_category', __('Category archives', 'sobre-seo'), __('Keep them indexed if your categories have their own description and are real topic pages.', 'sobre-seo'), $home . '/category/example/');
				$this->checkbox('noindex_tag', __('Tag archives', 'sobre-seo'), __('Tags often produce many thin pages with one or two posts.', 'sobre-seo'), $home . '/tag/example/');
				?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e('Custom taxonomies', 'sobre-seo'); ?></th>
			<td>
				<?php $taxonomies = Settings::custom_taxonomies(); ?>
				<?php if (!$taxonomies) : ?>
					<p><?php esc_html_e('No custom taxonomy on this site. Taxonomies added later by the theme or a plugin will appear here.', 'sobre-seo'); ?></p>
				<?php else : ?>
					<p><?php esc_html_e('Taxonomies added by the theme or plugins (portfolio types, product brands...). Hide those whose archives have no real content of their own.', 'sobre-seo'); ?></p>
					<?php foreach ($taxonomies as $taxonomy) : ?>
						<?php
						$object = get_taxonomy($taxonomy);
						$terms = get_terms(['taxonomy' => $taxonomy, 'number' => 1, 'hide_empty' => false]);
						$example = $terms && !is_wp_error($terms) ? get_term_link($terms[0]) : '';
						?>
						<p>
							<label><input type="checkbox" name="<?php echo esc_attr(self::name('noindex_taxonomies', true)); ?>" value="<?php echo esc_attr($taxonomy); ?>" <?php checked(in_array($taxonomy, (array) Settings::get('noindex_taxonomies'), true)); ?>> <?php echo esc_html($object->labels->name); ?> <code><?php echo esc_html($taxonomy); ?></code></label>
							<?php if ($example && !is_wp_error($example)) : ?>
								<br><span class="description">
									<?php
									/* translators: %s: example address on this site */
									printf(esc_html__('Example: %s', 'sobre-seo'), '<code>' . esc_html($example) . '</code>');
									?>
								</span>
							<?php endif; ?>
						</p>
					<?php endforeach; ?>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e('Attachment pages', 'sobre-seo'); ?></th>
			<td><?php $this->checkbox('redirect_attachments', __('Redirect them to the content they belong to, or to the file', 'sobre-seo'), __('WordPress can create a page for each uploaded file, with only the image on it: a thin page with no value for search engines.', 'sobre-seo'), untrailingslashit(home_url()) . '/my-photo/'); ?></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e('IndexNow', 'sobre-seo'); ?></th>
			<td>
				<?php $this->checkbox('indexnow', __('Send published or updated content to Bing and the other IndexNow search engines', 'sobre-seo'), __('Not Google. Production sites only. Content set to noindex is not sent.', 'sobre-seo')); ?>
				<?php if (IndexNow::handled_elsewhere()) : ?>
					<p><strong><?php esc_html_e('The IndexNow module of Sobre Utilities is enabled: it sends the URLs, so Sobre SEO does not send them twice.', 'sobre-seo'); ?></strong></p>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e('IndexNow: post types', 'sobre-seo'); ?></th>
			<td>
				<?php $this->post_type_list('indexnow_post_types', $s['indexnow_post_types']); ?>
				<p class="description"><?php esc_html_e('None checked: every public post type.', 'sobre-seo'); ?></p>
			</td>
		</tr>
		<?php
	}

	private function tab_cleanup(array $s): void {
		?>
		<tr>
			<th scope="row"><?php esc_html_e('Clean <head>', 'sobre-seo'); ?></th>
			<td>
				<?php
				$this->checkbox('cleanup_head', __('Remove unneeded links', 'sobre-seo'), __('Lighter pages: removes from every page lines that visitors and search engines do not need: WordPress version (useful to attackers), RSD, Windows Live Writer, shortlink, REST API and oEmbed discovery links, previous and next links.', 'sobre-seo'));
				$this->checkbox('cleanup_feeds', __('Remove feed links', 'sobre-seo'), __('Only if the site has no RSS readers: feeds keep working, they are just no longer announced.', 'sobre-seo'));
				$this->checkbox('disable_emoji', __('Disable emoji scripts', 'sobre-seo'), __('Emojis are then displayed by the visitor’s system.', 'sobre-seo'));
				?>
			</td>
		</tr>
		<?php
	}

	private function tab_robots(array $s): void {
		?>
		<tr>
			<th scope="row"><label for="sobre-seo-robots"><?php esc_html_e('robots.txt rules', 'sobre-seo'); ?></label></th>
			<td>
				<?php $file = RobotsTxt::physical_file(); ?>
				<?php if ($file) : ?>
					<div class="notice notice-warning inline"><p>
						<?php
						/* translators: %s: path of the robots.txt file on the server */
						printf(esc_html__('The file %s exists: the web server serves it before WordPress, so it takes precedence and these rules are not used. Delete it to use them.', 'sobre-seo'), '<code>' . esc_html($file) . '</code>');
						?>
					</p></div>
				<?php else : ?>
					<p>
						<?php
						/* translators: %s: path of the robots.txt file on the server */
						printf(esc_html__('No robots.txt file in %s: WordPress serves these rules. If a file is added there, it will take precedence.', 'sobre-seo'), '<code>' . esc_html(RobotsTxt::public_root() . '/') . '</code>');
						?>
					</p>
				<?php endif; ?>
				<?php $blocked = get_option('blog_public') ? RobotsTxt::blocked_robots(RobotsTxt::served_rules()) : []; ?>
				<?php if ($blocked) : ?>
					<div class="notice notice-error inline"><p>
						<?php
						/* translators: %s: names of robots, separated by commas */
						printf(esc_html__('These rules keep %s out of the whole site: it will not appear in their results, nor in the answers of the AI assistants that use them.', 'sobre-seo'), '<strong>' . esc_html(implode(', ', $blocked)) . '</strong>');
						?>
					</p></div>
				<?php endif; ?>
				<textarea id="sobre-seo-robots" class="large-text code" rows="14" name="<?php echo esc_attr(self::name('robots_txt')); ?>" placeholder="<?php echo esc_attr("User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php"); ?>"><?php echo esc_textarea($s['robots_txt']); ?></textarea>
				<p class="description">
					<?php esc_html_e('Empty: the WordPress rules. No file is written: WordPress serves these rules at /robots.txt.', 'sobre-seo'); ?>
					<?php
					/* translators: %s: sitemap URL */
					printf(esc_html__('The sitemap line is added if missing: %s', 'sobre-seo'), '<a href="' . esc_url(get_sitemap_url('index')) . '" target="_blank" rel="noopener">' . esc_html(get_sitemap_url('index')) . '</a>');
					?>
				</p>
				<p><a href="<?php echo esc_url(home_url('/robots.txt')); ?>" target="_blank" rel="noopener"><?php esc_html_e('See the current robots.txt', 'sobre-seo'); ?></a></p>
			</td>
		</tr>
		<?php
	}

	private function indexnow_key(): void {
		$key = IndexNow::key();
		?>
		<div class="postbox">
		<div class="postbox-header"><h2 class="hndle is-non-sortable"><?php esc_html_e('IndexNow key', 'sobre-seo'); ?></h2></div>
		<div class="inside">
		<p>
			<?php
			/* translators: %s: URL of the key file */
			printf(esc_html__('Key file: %s', 'sobre-seo'), '<a href="' . esc_url(home_url('/' . $key . '.txt')) . '" target="_blank" rel="noopener">' . esc_html(home_url('/' . $key . '.txt')) . '</a>');
			?>
		</p>
		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr(self::REGENERATE); ?>">
			<?php wp_nonce_field(self::REGENERATE); ?>
			<?php submit_button(__('Create a new key', 'sobre-seo'), 'secondary', 'submit', false); ?>
		</form>
		</div>
		</div>
		<?php
	}

	public function regenerate_key(): void {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You are not allowed to do this.', 'sobre-seo'), 403);
		}
		check_admin_referer(self::REGENERATE);
		IndexNow::regenerate_key();
		wp_safe_redirect(add_query_arg('sobre-seo-key', '1', admin_url('options-general.php?page=' . self::PAGE . '&tab=indexing')));
		exit;
	}
}
