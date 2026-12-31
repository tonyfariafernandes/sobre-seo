=== Sobre SEO ===
Contributors: ruraweb
Tags: seo, meta description, open graph, schema, robots.txt
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight SEO, nothing more: title, description and robots per content, sharing tags, structured data, robots.txt, clean-up and IndexNow.

== Description ==

Lightweight SEO for WordPress, nothing more. No script on the public site, no dashboard to learn: native settings in Settings > Sobre SEO, in five tabs.

* **Per content**: SEO title, meta description, structured data type, noindex and nofollow. From WordPress 7.2, in a Sobre SEO panel of the post summary made of the native fields of WordPress (Entity Fields API); in the classic editor and before 7.2, in a box below the content.
* **Sharing tags**: Open Graph and Twitter card, with the featured image or a default image.
* **Structured data**: one JSON-LD block per page: the site, the publisher (organization, person or local business with address and opening hours), the author, the main type of each content (WebPage, Article, BlogPosting…), the breadcrumb trail if the theme shows one, and a FAQ detected in the content.
* **Indexing**: noindex on search results, date archives and the archives you choose; attachment pages redirected; the WordPress sitemap follows the same settings.
* **robots.txt**: your rules served by WordPress, no file written, with a warning when they keep Google, Bing or the AI assistants' robots out of the site.
* **Clean-up** of the head of the pages (version, RSD, shortlink, emoji scripts…), **site verification** tags (Google, Bing…), an **SEO column** in the content lists, and **IndexNow** (off by default).
* **Recommendations**: a dozen WordPress settings worth checking, each marked done or to do, read from the options without any scan.
* **Import** the SEO data of each content from Yoast SEO or Rank Math, and **export or import** the settings between sites (JSON file).

When another SEO plugin is active (Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, Slim SEO), Sobre SEO writes no tags: only the clean-up, the attachment redirect and IndexNow keep working.

The full documentation is in the README of the development repository: https://github.com/tonyfariafernandes/sobre-seo

== External services ==

Sobre SEO connects to one external service, IndexNow, and only when its IndexNow setting is enabled (it is off by default).

* **IndexNow** (https://www.indexnow.org/): an open protocol shared by several search engines (Bing and others, not Google), to tell them that a page of the site was published or updated.
* **What is sent, and when**: each time public content of a chosen post type is published or updated, its address, the host name of the site, the IndexNow key of the site and the address of its key file are sent to https://api.indexnow.org/indexnow. No content, no personal data, nothing about the visitors. Content set to noindex is not sent.
* Nothing is sent while the setting is off, on sites that are not in production, or when the IndexNow module of Sobre Utilities sends instead.
* IndexNow terms: https://www.indexnow.org/terms

== Installation ==

1. Upload the plugin to `wp-content/plugins/`, or install it from Plugins > Add New.
2. Activate it, then open Settings > Sobre SEO.

Deleting the plugin from the Plugins screen removes its settings. The SEO title, description and robots of each content and the authors' public profiles are kept.

== Frequently Asked Questions ==

= Can I use it with Yoast SEO or Rank Math? =

Yes, but it then writes no tags: it keeps only the clean-up, the attachment redirect and IndexNow. To switch to Sobre SEO, import their data from the Content tab, then deactivate them.

= Does it write a robots.txt file? =

No. WordPress serves the rules at /robots.txt. A real robots.txt file at the public root takes precedence: the settings page shows its path.

= I also use Sobre Utilities. Is IndexNow sent twice? =

No. When the IndexNow module of Sobre Utilities is enabled, Sobre SEO lets it send.

= Will my FAQ appear in Google results? =

No: Google no longer shows FAQ results since 7 May 2026. The FAQPage markup stays valid and describes questions visible on the page.

== For developers ==

* Post meta, registered with `register_post_meta()` and shown in the REST API (`edit` context) to whoever can edit the content: `_sobre_seo_title`, `_sobre_seo_description`, `_sobre_seo_noindex`, `_sobre_seo_nofollow` (`'1'`), `_sobre_seo_schema` (a type, or `none`).
* User meta: `sobre_seo_same_as` (public profiles, one URL per line).
* Options: `sobre_seo_settings`, `sobre_seo_indexnow_key`.
* `\Sobre\SEO\IndexNow::send( array $urls )`: sends URLs of the site, returns the HTTP code (200 or 202 = accepted).
* Filter `sobre_seo_indexnow_skip( bool $skip, WP_Post $post )`.
* Filter `sobre_seo_excluded_post_types( string[] $types )`: post types always kept out of search engines (default: `cmplz-processing`, `cmplz-dataleak`).

== Translations ==

English, French.

== Changelog ==

= 1.2.3 =
* The column of the content lists is now named "Sobre SEO", like the panel of the editor, to tell it from the columns of other plugins.

= 1.2.2 =
* Fixed: the SEO column of the content lists now also shows for the post types of other plugins and of the theme, not only for posts and pages.

= 1.2.1 =
* The automatic description (meta description, Open Graph, structured data) leaves out e-mail addresses and the word that introduces them: the tags of the head are read by the robots that collect addresses.

= 1.2.0 =
* The SEO settings of each content are registered post meta (`register_post_meta()`): the REST API reads, checks and saves them, for whoever can edit the content.
* WordPress 7.2+: they are edited in a Sobre SEO panel of the post summary of the block editor (Entity Fields API), without any script. The Sobre SEO box stays for the classic editor and older versions of WordPress.
* Same meta keys: existing values keep working, nothing to migrate.

= 1.1.0 =
* Compliance documents (Complianz: processing agreements, data leaks) and public post types without a page of their own are kept out of search engines, the sitemap and the settings (filter `sobre_seo_excluded_post_types`).

= 1.0.0 =
* First public version.

== License ==

GPL-2.0-or-later.

Made by Tony Faria-Fernandes, Adopt'un site: https://adoptunsite.fr/. Also by the same author: Sobre Utilities.
