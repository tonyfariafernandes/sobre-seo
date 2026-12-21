<?php
/**
 * Structured data, one JSON-LD block per page: the site (WebSite) and who publishes it (Organization, Person or a
 * local business), the main type of the content (chosen in its SEO box, otherwise for its post type), the breadcrumb trail
 * and, detected in the content, a FAQ (at least two Details blocks: question in the summary, answer inside).
 */

namespace Sobre\SEO\Front;

use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class Schema {

	public function __construct() {
		add_action('wp_head', [$this, 'output'], 2);
	}

	public function output(): void {
		if (!Settings::get('schema') || is_404() || is_feed()) {
			return;
		}

		$graph = [$this->website(), $this->publisher()];
		$post = Head::current_post();
		$url = Head::url();
		$breadcrumb = Settings::get('schema_breadcrumbs') ? $this->breadcrumb() : null;

		if ($post && is_singular() && $url !== '') {
			$main = $this->main_node($post, $url, $breadcrumb !== null);
			if ($main) {
				$graph[] = $main;
			}
			if (Settings::get('schema_faq') && !post_password_required($post)) {
				$faq = $this->faq($post, $url);
				if ($faq) {
					$graph[] = $faq;
				}
			}
		}
		if ($breadcrumb) {
			$graph[] = $breadcrumb;
		}

		echo '<script type="application/ld+json">'
			. wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)
			. "</script>\n";
	}

	private static function id(string $fragment): string {
		return home_url('/') . '#' . $fragment;
	}

	private function website(): array {
		return [
			'@type' => 'WebSite',
			'@id' => self::id('website'),
			'url' => home_url('/'),
			'name' => (string) get_bloginfo('name'),
			'inLanguage' => get_bloginfo('language'),
			'publisher' => ['@id' => self::id('publisher')],
		];
	}

	/** Logo set in the settings, else the logo of the theme, else the site icon. */
	private static function logo(): string {
		$logo = (string) Settings::get('schema_logo');
		if ($logo === '' && has_custom_logo()) {
			$logo = (string) wp_get_attachment_image_url((int) get_theme_mod('custom_logo'), 'full');
		}

		return $logo !== '' ? $logo : (string) get_site_icon_url(512);
	}

	private function publisher(): array {
		$type = (string) Settings::get('schema_type');
		$logo = self::logo();
		$same_as = array_values(array_filter(preg_split('/\R/', (string) Settings::get('schema_same_as'))));
		$node = [
			'@type' => $type === 'LocalBusiness' ? (string) Settings::get('schema_business_type') : $type,
			'@id' => self::id('publisher'),
			'name' => (string) Settings::get('schema_name') ?: (string) get_bloginfo('name'),
			'url' => home_url('/'),
		];

		if ($logo !== '') {
			if ($type === 'Person') {
				$node['image'] = $logo;
			} else {
				$node['logo'] = $logo;
				$node['image'] = $logo;
			}
		}
		if ($same_as) {
			$node['sameAs'] = $same_as;
		}

		if ($type === 'LocalBusiness') {
			$address = array_filter([
				'@type' => 'PostalAddress',
				'streetAddress' => (string) Settings::get('schema_street'),
				'postalCode' => (string) Settings::get('schema_postal_code'),
				'addressLocality' => (string) Settings::get('schema_city'),
				'addressCountry' => (string) Settings::get('schema_country'),
			]);
			if (count($address) > 1) {
				$node['address'] = $address;
			}
			if (Settings::get('schema_phone') !== '') {
				$node['telephone'] = (string) Settings::get('schema_phone');
			}
			$hours = self::opening_hours((string) Settings::get('schema_hours'));
			if ($hours) {
				$node['openingHoursSpecification'] = $hours;
			}
			$latitude = (string) Settings::get('schema_latitude');
			$longitude = (string) Settings::get('schema_longitude');
			if ($latitude !== '' && $longitude !== '') {
				$node['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $latitude, 'longitude' => (float) $longitude];
			}
			$areas = array_values(array_filter(array_map('trim', preg_split('/[,\n]/', (string) Settings::get('schema_area_served')))));
			if ($areas) {
				$node['areaServed'] = count($areas) === 1 ? $areas[0] : $areas;
			}
		}

		return $node;
	}

	/**
	 * Opening hours typed as "Mo-Fr 09:00-18:00" (one line per period, several time ranges separated by commas)
	 * turned into OpeningHoursSpecification, the format documented by Google. Lines that cannot be read are skipped.
	 */
	public static function opening_hours(string $text): array {
		$days = ['Mo' => 'Monday', 'Tu' => 'Tuesday', 'We' => 'Wednesday', 'Th' => 'Thursday', 'Fr' => 'Friday', 'Sa' => 'Saturday', 'Su' => 'Sunday'];
		$order = array_keys($days);
		$specs = [];
		foreach (preg_split('/\R/', $text) as $line) {
			if (!preg_match('/^\s*([A-Za-z]{2}(?:\s*[-,]\s*[A-Za-z]{2})*)\s+(\d{1,2}:\d{2}\s*-\s*\d{1,2}:\d{2}(?:\s*,\s*\d{1,2}:\d{2}\s*-\s*\d{1,2}:\d{2})*)\s*$/', $line, $m)) {
				continue;
			}
			$line_days = [];
			foreach (preg_split('/\s*,\s*/', $m[1]) as $part) {
				$range = preg_split('/\s*-\s*/', ucfirst(strtolower($part)));
				$from = array_search(ucfirst(strtolower($range[0])), $order, true);
				$to = array_search(ucfirst(strtolower($range[1] ?? $range[0])), $order, true);
				if ($from === false || $to === false || $to < $from) {
					continue 2;
				}
				for ($i = $from; $i <= $to; $i++) {
					$line_days[] = $days[$order[$i]];
				}
			}
			foreach (preg_split('/\s*,\s*/', $m[2]) as $times) {
				[$opens, $closes] = array_map(function ($time) {
					return str_pad(trim($time), 5, '0', STR_PAD_LEFT);
				}, explode('-', $times));
				$specs[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array_values(array_unique($line_days)), 'opens' => $opens, 'closes' => $closes];
			}
		}

		return $specs;
	}

	/** Author of an article: their public profiles; the publisher itself when it is the only author and a person. */
	private function author(int $user_id): ?array {
		$author = get_userdata($user_id);
		if (!$author) {
			return null;
		}
		if (Settings::get('schema_type') === 'Person' && count(get_users(['has_published_posts' => true, 'fields' => 'ID', 'number' => 2])) === 1) {
			return ['@id' => self::id('publisher')];
		}
		$node = ['@type' => 'Person', 'name' => $author->display_name];
		// No link to an author archive that is kept out of search engines
		if (!Settings::get('noindex_author')) {
			$node['url'] = get_author_posts_url($author->ID);
		}
		$same_as = array_values(array_filter(preg_split('/\R/', (string) get_user_meta($author->ID, \Sobre\SEO\Admin\UserProfile::META, true))));
		if ($same_as) {
			$node['sameAs'] = $same_as;
		}

		return $node;
	}

	/** Type chosen for this post type: WebPage, Article or BlogPosting; null for none. */
	private function main_node(\WP_Post $post, string $url, bool $with_breadcrumb): ?array {
		$type = Settings::content_type($post);
		if ($type === '') {
			return null;
		}

		$title = wp_strip_all_tags(get_the_title($post));
		$description = Head::description();
		$image = Head::image();

		if (in_array($type, Settings::PAGE_TYPES, true)) {
			$node = [
				'@type' => $type,
				'@id' => $url . '#webpage',
				'url' => $url,
				'name' => $title,
				'isPartOf' => ['@id' => self::id('website')],
				'inLanguage' => get_bloginfo('language'),
				'datePublished' => get_post_time('c', true, $post),
				'dateModified' => get_post_modified_time('c', true, $post),
			];
			// Page presenting a person: the publisher when it is a person, otherwise the author of the page
			if ($type === 'ProfilePage') {
				$person = Settings::get('schema_type') === 'Person' ? ['@id' => self::id('publisher')] : $this->author((int) $post->post_author);
				if ($person) {
					$node['mainEntity'] = $person;
				}
			}
		} else {
			$author = $this->author((int) $post->post_author);
			$node = [
				'@type' => $type,
				'@id' => $url . '#article',
				'headline' => mb_substr($title, 0, 110),
				'mainEntityOfPage' => $url,
				'isPartOf' => ['@id' => self::id('website')],
				'inLanguage' => get_bloginfo('language'),
				'datePublished' => get_post_time('c', true, $post),
				'dateModified' => get_post_modified_time('c', true, $post),
				'publisher' => ['@id' => self::id('publisher')],
			];
			if ($author) {
				$node['author'] = $author;
			}
		}

		if ($description !== '') {
			$node['description'] = $description;
		}
		if ($image) {
			$node['image'] = $image[0];
		}
		if ($with_breadcrumb) {
			$node['breadcrumb'] = ['@id' => $url . '#breadcrumb'];
		}

		return $node;
	}

	/** Home > parents (pages, category or post type archive, parent terms) > current page. */
	private function breadcrumb(): ?array {
		$items = [[__('Home', 'sobre-seo'), home_url('/')]];
		$object = get_queried_object();
		$url = Head::url();

		if (is_front_page() || $url === '') {
			return null;
		}

		if (is_singular() && $object instanceof \WP_Post) {
			if ($object->post_type === 'post') {
				$categories = get_the_category($object->ID);
				if ($categories) {
					foreach (array_reverse(get_ancestors($categories[0]->term_id, 'category')) as $ancestor) {
						$items[] = [get_term($ancestor)->name, get_term_link($ancestor)];
					}
					$items[] = [$categories[0]->name, get_category_link($categories[0])];
				}
			} elseif (is_post_type_hierarchical($object->post_type)) {
				foreach (array_reverse(get_post_ancestors($object)) as $ancestor) {
					$items[] = [get_the_title($ancestor), get_permalink($ancestor)];
				}
			} elseif (get_post_type_archive_link($object->post_type)) {
				$items[] = [get_post_type_object($object->post_type)->labels->name, get_post_type_archive_link($object->post_type)];
			}
			$items[] = [get_the_title($object), $url];
		} elseif ($object instanceof \WP_Term) {
			foreach (array_reverse(get_ancestors($object->term_id, $object->taxonomy)) as $ancestor) {
				$items[] = [get_term($ancestor)->name, get_term_link($ancestor)];
			}
			$items[] = [$object->name, $url];
		} else {
			return null;
		}

		$list = [];
		foreach ($items as $position => [$name, $link]) {
			if (is_wp_error($link) || !$link) {
				continue;
			}
			$list[] = ['@type' => 'ListItem', 'position' => count($list) + 1, 'name' => wp_strip_all_tags(html_entity_decode($name, ENT_QUOTES, 'UTF-8')), 'item' => $link];
		}

		return count($list) > 1 ? ['@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $list] : null;
	}

	/** FAQPage from the Details blocks of the content (at least two). */
	private function faq(\WP_Post $post, string $url): ?array {
		if (strpos($post->post_content, '<!-- wp:details') === false) {
			return null;
		}

		$questions = [];
		$walk = function (array $blocks) use (&$walk, &$questions) {
			foreach ($blocks as $block) {
				if (($block['blockName'] ?? '') === 'core/details') {
					$html = render_block($block);
					if (preg_match('#<summary[^>]*>(.*?)</summary>(.*)</details>#s', $html, $m)) {
						$question = trim(wp_strip_all_tags(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8')));
						$answer = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'))));
						if ($question !== '' && $answer !== '') {
							$questions[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
						}
					}
				} elseif (!empty($block['innerBlocks'])) {
					$walk($block['innerBlocks']);
				}
			}
		};
		$walk(parse_blocks($post->post_content));

		return count($questions) >= 2 ? ['@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $questions] : null;
	}
}
