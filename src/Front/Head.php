<?php
/**
 * Tags in <head>: page title, meta description, Open Graph and Twitter card. Structured data: Schema.
 * WordPress already prints the canonical link.
 */

namespace Sobre\SEO\Front;

use Sobre\SEO\Admin\MetaBox;
use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class Head {

	public function __construct() {
		add_filter('document_title_parts', [$this, 'title_parts'], 20);
		add_action('wp_head', [$this, 'tags'], 1);
	}

	/** The post whose SEO fields apply: the content, the static front page or the posts page. */
	public static function current_post(): ?\WP_Post {
		if (is_singular()) {
			return get_queried_object() instanceof \WP_Post ? get_queried_object() : null;
		}
		if (is_home() && !is_front_page() && get_option('page_for_posts')) {
			return get_post((int) get_option('page_for_posts'));
		}

		return null;
	}

	/** Front page listing the latest posts (no static page). */
	private static function is_posts_front(): bool {
		return is_front_page() && is_home();
	}

	/** Custom title for this page, or '' to keep WordPress's. */
	private static function custom_title(): string {
		$post = self::current_post();

		return $post ? (string) get_post_meta($post->ID, MetaBox::TITLE, true) : '';
	}

	public function title_parts(array $parts): array {
		$custom = self::custom_title();
		if ($custom !== '') {
			// A custom title is used as written, without the site name
			return ['title' => $custom];
		}
		if (!Settings::get('title_site_name') && !is_front_page()) {
			unset($parts['site'], $parts['tagline']);
		}

		return $parts;
	}

	/**
	 * Plain text cut to $max characters on a word boundary. E-mail addresses are left out, with the word that introduces
	 * them ("à", "at", ":"): the tags of <head> are read by the robots that collect addresses.
	 */
	public static function excerpt(string $text, int $max = 155): string {
		$text = html_entity_decode(wp_strip_all_tags(strip_shortcodes($text)), ENT_QUOTES, 'UTF-8');
		$text = preg_replace('/(?:\s+(?:à|a|at|to|:))?\s*[\p{L}0-9._%+-]+@[\p{L}0-9-]+(?:\.[\p{L}0-9-]+)*\.\p{L}{2,}/u', '', $text);
		$text = trim(preg_replace(['/[(\[<]\s*[)\]>]/u', '/\s+/u', '/\s+([,.;:!?)])/u'], ['', ' ', '$1'], $text));
		if (mb_strlen($text) <= $max) {
			return $text;
		}
		$cut = mb_substr($text, 0, $max - 1);
		$space = mb_strrpos($cut, ' ');

		return rtrim($space > $max / 2 ? mb_substr($cut, 0, $space) : $cut, " ,;:.") . '…';
	}

	public static function description(): string {
		$post = self::current_post();
		if ($post) {
			$meta = (string) get_post_meta($post->ID, MetaBox::DESCRIPTION, true);
			if ($meta !== '') {
				return $meta;
			}
			if (post_password_required($post)) {
				return '';
			}

			return self::excerpt(has_excerpt($post) ? $post->post_excerpt : $post->post_content);
		}
		if (self::is_posts_front()) {
			return self::excerpt((string) get_bloginfo('description'));
		}
		if (is_category() || is_tag() || is_tax()) {
			return self::excerpt(term_description());
		}

		return '';
	}

	/** Sharing title: the custom title, or the content or archive title alone. */
	private static function share_title(): string {
		$custom = self::custom_title();
		if ($custom !== '') {
			return $custom;
		}
		$post = self::current_post();
		if ($post) {
			return get_the_title($post);
		}
		if (self::is_posts_front()) {
			return (string) get_bloginfo('name');
		}

		return wp_get_document_title();
	}

	public static function url(): string {
		$post = self::current_post();
		if (is_front_page()) {
			return home_url('/');
		}
		if ($post) {
			return (string) (wp_get_canonical_url($post) ?: get_permalink($post));
		}
		if (is_category() || is_tag() || is_tax()) {
			$link = get_term_link(get_queried_object());

			return is_wp_error($link) ? '' : $link;
		}

		return '';
	}

	/** [url, width, height] of the sharing image, or null. */
	public static function image(): ?array {
		$post = self::current_post();
		// The featured image, then the default sharing image
		if ($post && has_post_thumbnail($post)) {
			$src = wp_get_attachment_image_src(get_post_thumbnail_id($post), 'full');
			if ($src) {
				return [$src[0], (int) $src[1], (int) $src[2]];
			}
		}
		$default = (string) Settings::get('default_image');

		return $default !== '' ? [$default, 0, 0] : null;
	}

	public function tags(): void {
		if (is_404() || is_feed()) {
			return;
		}

		$description = self::description();
		$title = self::share_title();
		$url = self::url();
		$image = self::image();
		$post = self::current_post();
		$is_article = $post && $post->post_type === 'post' && is_singular();

		$tags = [];
		if ($description !== '') {
			$tags[] = ['name', 'description', $description];
		}
		$tags[] = ['property', 'og:locale', get_locale()];
		$tags[] = ['property', 'og:type', $is_article ? 'article' : 'website'];
		$tags[] = ['property', 'og:site_name', (string) get_bloginfo('name')];
		$tags[] = ['property', 'og:title', $title];
		if ($description !== '') {
			$tags[] = ['property', 'og:description', $description];
		}
		if ($url !== '') {
			$tags[] = ['property', 'og:url', $url];
		}
		if ($image) {
			$tags[] = ['property', 'og:image', $image[0]];
			if ($image[1] && $image[2]) {
				$tags[] = ['property', 'og:image:width', (string) $image[1]];
				$tags[] = ['property', 'og:image:height', (string) $image[2]];
			}
		}
		if ($is_article) {
			$tags[] = ['property', 'article:published_time', get_post_time('c', true, $post)];
			$tags[] = ['property', 'article:modified_time', get_post_modified_time('c', true, $post)];
		}
		$tags[] = ['name', 'twitter:card', $image ? 'summary_large_image' : 'summary'];
		// Ownership of the site for Google Search Console and Bing Webmaster Tools, on the home page only
		if (is_front_page()) {
			foreach ((array) Settings::get('verification') as $name => $code) {
				if (isset(Settings::VERIFICATION_TOOLS[$name])) {
					$tags[] = ['name', $name, (string) $code];
				}
			}
		}

		foreach ($tags as [$attribute, $name, $content]) {
			if ($content === '') {
				continue;
			}
			printf('<meta %s="%s" content="%s">' . "\n", esc_attr($attribute), esc_attr($name), esc_attr($content));
		}
	}
}
