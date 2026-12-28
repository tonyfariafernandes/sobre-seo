<?php
/**
 * Settings: one option, saved one tab at a time (the values of the other tabs are kept).
 */

namespace Sobre\SEO;

defined('ABSPATH') || exit;

final class Settings {

	const OPTION = 'sobre_seo_settings';

	/** Tab => its keys. Booleans are checkboxes: absent from a saved tab = off. */
	const TABS = [
		'content' => ['post_types', 'title_site_name', 'default_image', 'verification'],
		'schema' => ['schema', 'schema_type', 'schema_name', 'schema_logo', 'schema_same_as', 'schema_business_type', 'schema_street', 'schema_postal_code', 'schema_city', 'schema_country', 'schema_phone', 'schema_hours', 'schema_latitude', 'schema_longitude', 'schema_area_served', 'schema_post_types', 'schema_breadcrumbs', 'schema_faq'],
		'indexing' => ['noindex_search', 'noindex_date', 'noindex_author', 'noindex_category', 'noindex_tag', 'noindex_taxonomies', 'redirect_attachments', 'indexnow', 'indexnow_post_types'],
		'cleanup' => ['cleanup_head', 'cleanup_feeds', 'disable_emoji'],
		'robots' => ['robots_txt'],
	];

	const BOOLEANS = ['title_site_name', 'schema', 'schema_breadcrumbs', 'schema_faq', 'noindex_search', 'noindex_date', 'noindex_author', 'noindex_category', 'noindex_tag', 'redirect_attachments', 'indexnow', 'cleanup_head', 'cleanup_feeds', 'disable_emoji'];

	/** @var array|null */
	private static $cache = null;

	public static function defaults(): array {
		return [
			'post_types' => [],
			'title_site_name' => true,
			'default_image' => '',
			'verification' => [],
			'schema' => true,
			'schema_type' => 'Organization',
			'schema_name' => '',
			'schema_logo' => '',
			'schema_same_as' => '',
			'schema_business_type' => 'LocalBusiness',
			'schema_street' => '',
			'schema_postal_code' => '',
			'schema_city' => '',
			'schema_country' => '',
			'schema_phone' => '',
			'schema_hours' => '',
			'schema_latitude' => '',
			'schema_longitude' => '',
			'schema_area_served' => '',
			'schema_post_types' => ['post' => 'BlogPosting', 'page' => 'WebPage'],
			'schema_breadcrumbs' => false,
			'schema_faq' => true,
			'noindex_search' => true,
			'noindex_date' => true,
			'noindex_author' => false,
			'noindex_category' => false,
			'noindex_tag' => false,
			'noindex_taxonomies' => [],
			'redirect_attachments' => false,
			'indexnow' => false,
			'indexnow_post_types' => [],
			'cleanup_head' => false,
			'cleanup_feeds' => false,
			'disable_emoji' => false,
			'robots_txt' => '',
		];
	}

	public static function all(): array {
		if (self::$cache === null) {
			$saved = get_option(self::OPTION, []);
			self::$cache = array_merge(self::defaults(), is_array($saved) ? $saved : []);
		}

		return self::$cache;
	}

	public static function get(string $key) {
		return self::all()[$key] ?? null;
	}

	public static function flush(): void {
		self::$cache = null;
	}

	/**
	 * Internal documents of compliance plugins: registered as public by some of them, they must never reach search
	 * engines (Complianz Premium: processing agreements and data breach reports).
	 */
	const INTERNAL_POST_TYPES = ['cmplz-processing', 'cmplz-dataleak'];

	/** Registered public post types kept out of search engines: internal documents, or no page of their own. */
	public static function excluded_post_types(): array {
		$excluded = [];
		$internal = (array) apply_filters('sobre_seo_excluded_post_types', self::INTERNAL_POST_TYPES);
		foreach (get_post_types(['public' => true]) as $type) {
			if ($type !== 'attachment' && (in_array($type, $internal, true) || !is_post_type_viewable($type))) {
				$excluded[] = $type;
			}
		}

		return $excluded;
	}

	/** Public post types handled by the plugin: every public type, except attachments and the excluded ones. */
	public static function public_post_types(): array {
		return array_values(array_diff(get_post_types(['public' => true]), ['attachment'], self::excluded_post_types()));
	}

	/** Post types that get the SEO box: the selected ones, or every public post type. */
	public static function post_types(): array {
		$public = self::public_post_types();
		$selected = array_values(array_intersect((array) self::get('post_types'), $public));

		return $selected ?: $public;
	}

	/** Publisher types and local business types offered in the settings. */
	const SCHEMA_TYPES = ['Organization', 'Person', 'LocalBusiness'];
	const BUSINESS_TYPES = ['LocalBusiness', 'ProfessionalService', 'HomeAndConstructionBusiness', 'Store', 'FoodEstablishment', 'LodgingBusiness', 'HealthAndBeautyBusiness', 'AutomotiveBusiness'];
	/** Main schema of a content ('' = none). The first four describe a page, the last three an article. */
	const CONTENT_TYPES = ['', 'WebPage', 'AboutPage', 'ContactPage', 'CollectionPage', 'ProfilePage', 'Article', 'BlogPosting', 'NewsArticle'];
	const PAGE_TYPES = ['WebPage', 'AboutPage', 'ContactPage', 'CollectionPage', 'ProfilePage'];

	/** Translated labels of the content types. */
	public static function content_type_labels(): array {
		return [
			'' => __('None', 'sobre-seo'),
			'WebPage' => __('Web page (WebPage)', 'sobre-seo'),
			'AboutPage' => __('About page (AboutPage)', 'sobre-seo'),
			'ProfilePage' => __('Author page (ProfilePage)', 'sobre-seo'),
			'ContactPage' => __('Contact page (ContactPage)', 'sobre-seo'),
			'CollectionPage' => __('List of contents (CollectionPage)', 'sobre-seo'),
			'Article' => __('Article', 'sobre-seo'),
			'BlogPosting' => __('Blog post (BlogPosting)', 'sobre-seo'),
			'NewsArticle' => __('News article (NewsArticle)', 'sobre-seo'),
		];
	}

	/** Schema chosen for a content: its own choice in the SEO box, otherwise the one of its post type. */
	public static function content_type(\WP_Post $post): string {
		$own = (string) get_post_meta($post->ID, '_sobre_seo_schema', true);
		if ($own === 'none') {
			return '';
		}
		if (in_array($own, self::CONTENT_TYPES, true) && $own !== '') {
			return $own;
		}

		return (string) (((array) self::get('schema_post_types'))[$post->post_type] ?? '');
	}

	/** Verification meta tags understood: tag name => tool. */
	const VERIFICATION_TOOLS = [
		'google-site-verification' => 'Google Search Console',
		'msvalidate.01' => 'Bing Webmaster Tools',
		'yandex-verification' => 'Yandex Webmaster',
		'p:domain_verify' => 'Pinterest',
		'facebook-domain-verification' => 'Facebook',
	];

	/**
	 * Verification meta tags pasted as given by the tools. Nothing pasted is kept as is: only the codes of the known
	 * tags are kept (letters, digits, - and _), and the tags are written again by the plugin.
	 */
	public static function verification_tags(string $text): array {
		$codes = [];
		preg_match_all('/<meta\b[^>]*>/i', $text, $tags);
		foreach ($tags[0] as $tag) {
			if (!preg_match('/\bname\s*=\s*["\']([^"\']+)["\']/i', $tag, $name) || !preg_match('/\bcontent\s*=\s*["\']([^"\']+)["\']/i', $tag, $content)) {
				continue;
			}
			$name = strtolower(trim($name[1]));
			$code = preg_replace('/[^A-Za-z0-9_\-]/', '', $content[1]);
			if (isset(self::VERIFICATION_TOOLS[$name]) && $code !== '') {
				$codes[$name] = $code;
			}
		}

		return $codes;
	}

	/** Public taxonomies added by the theme or plugins (not categories, tags or post formats). */
	public static function custom_taxonomies(): array {
		return array_values(array_diff(get_taxonomies(['public' => true, '_builtin' => false]), ['post_format']));
	}

	public static function sanitize($input): array {
		$input = is_array($input) ? $input : [];
		self::flush();
		$stored = self::all();
		$tab = (string) ($input['_tab'] ?? '');
		// A known tab saves only its keys; a direct call (WP-CLI, code) may set any key
		$keys = isset(self::TABS[$tab]) ? self::TABS[$tab] : array_keys(self::defaults());
		$public = self::public_post_types();

		foreach ($keys as $key) {
			if (in_array($key, self::BOOLEANS, true)) {
				$stored[$key] = !empty($input[$key]);
				continue;
			}
			$value = $input[$key] ?? self::defaults()[$key];
			// A value of the wrong kind (list instead of text, or the reverse) is replaced by the default
			if (is_array($value) !== is_array(self::defaults()[$key]) && $key !== 'verification') {
				$value = self::defaults()[$key];
			}
			switch ($key) {
				case 'post_types':
				case 'indexnow_post_types':
					$stored[$key] = array_values(array_intersect(array_map('strval', (array) $value), $public));
					break;
				case 'default_image':
				case 'schema_logo':
					$stored[$key] = esc_url_raw(trim((string) $value), ['http', 'https']);
					break;
				case 'noindex_taxonomies':
					$stored[$key] = array_values(array_intersect(array_map('strval', (array) $value), self::custom_taxonomies()));
					break;
				case 'schema_type':
					$stored[$key] = in_array($value, self::SCHEMA_TYPES, true) ? $value : 'Organization';
					break;
				case 'schema_business_type':
					$stored[$key] = in_array($value, self::BUSINESS_TYPES, true) ? $value : 'LocalBusiness';
					break;
				case 'schema_post_types':
					$stored[$key] = [];
					foreach ($public as $type) {
						$choice = (string) (((array) $value)[$type] ?? '');
						$stored[$key][$type] = in_array($choice, self::CONTENT_TYPES, true) ? $choice : '';
					}
					break;
				case 'schema_same_as':
					// One public profile URL per line
					$urls = array_filter(array_map(function ($line) {
						return esc_url_raw(trim($line), ['https', 'http']);
					}, preg_split('/\R/', (string) $value)));
					$stored[$key] = implode("\n", $urls);
					break;
				case 'verification':
					// Pasted tags (form) or name => code pairs (settings already saved, imported file)
					if (is_array($value)) {
						$stored[$key] = [];
						foreach ($value as $name => $code) {
							$code = is_scalar($code) ? preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $code) : '';
							if (isset(self::VERIFICATION_TOOLS[$name]) && $code !== '') {
								$stored[$key][$name] = $code;
							}
						}
						break;
					}
					$stored[$key] = self::verification_tags((string) $value);
					break;
				case 'schema_latitude':
				case 'schema_longitude':
					$number = str_replace(',', '.', trim((string) $value));
					$limit = $key === 'schema_latitude' ? 90 : 180;
					$stored[$key] = is_numeric($number) && abs((float) $number) <= $limit ? (string) round((float) $number, 6) : '';
					break;
				case 'schema_hours':
					$stored[$key] = trim(sanitize_textarea_field((string) $value));
					break;
				case 'schema_country':
					$stored[$key] = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string) $value), 0, 2));
					break;
				case 'robots_txt':
					// Plain text, one directive per line: no tags, line breaks kept
					$stored[$key] = trim(sanitize_textarea_field((string) $value));
					break;
				default:
					$stored[$key] = sanitize_text_field((string) $value);
			}
		}

		self::flush();

		return array_intersect_key($stored, self::defaults());
	}
}
