=== Sobre SEO ===
Contributors: ruraweb
Tags: seo, meta description, open graph, schema, robots.txt
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight SEO, nothing more: title, description and robots per content, sharing tags, structured data, robots.txt, clean-up and IndexNow.

== Description ==

Lightweight SEO for WordPress, nothing more. No script on the public site, no dashboard to learn: native settings in Settings > Sobre SEO, in five tabs (Content, Structured data, Indexing, Clean-up, robots.txt).

* **Per content**: SEO title, meta description, structured data type (overrides the one of the post type), noindex and nofollow (choose the post types). From WordPress 7.2, in a Sobre SEO panel of the post summary of the block editor, made of the native fields of WordPress (Entity Fields API), without any script. In the classic editor and before 7.2, in the Sobre SEO box below the content, with the saved length under each field.
* **Page title**: custom title used as written; option to add the site name after the default title.
* **Sharing tags**: Open Graph (`og:title`, `og:description`, `og:url`, `og:image` with its size, `og:type` article or website, `og:locale`, `og:site_name`, article dates) and Twitter card. Sharing image: the featured image, otherwise the default image.
* **Structured data**: one JSON-LD block per page: `WebSite`, the publisher (`Organization`, `Person` or a local business with address, phone, opening hours in Google's format, coordinates and area served, plus public profiles), the author with the public profiles of their user profile (or the publisher itself on a one-person site), the main type of each content (`WebPage`, `AboutPage`, `ContactPage`, `CollectionPage`, `ProfilePage` (an author page, linked to the person and their public profiles), `Article`, `BlogPosting` or `NewsArticle`, set per post type and changeable in each content's SEO box), the breadcrumb trail (`BreadcrumbList`) and a `FAQPage` detected in the content (at least two Details blocks). The breadcrumb trail is off by default: turn it on only if the theme shows one.
* **Indexing**: `noindex, follow` on search results (default on), date archives (default on) and, if you want, author, category and tag archives and each custom taxonomy, listed one by one with an example address from the site. Attachment pages redirected to their content or file. The WordPress sitemap follows the same settings: noindex contents and hidden archives are left out of it. Internal documents of compliance plugins (Complianz Premium processing agreements and data breach reports) and public content types without a page of their own are always kept out: `noindex, nofollow`, no sitemap, no IndexNow, no SEO box.
* **robots.txt**: your rules served by WordPress through the `robots_txt` filter, no file written; sitemap line added if missing; warns when the rules served keep Googlebot, Bingbot or the AI assistants' robots (OAI-SearchBot, ChatGPT-User, Claude-SearchBot, PerplexityBot) out of the site. A real `robots.txt` at the public root (WordPress folder, or `web/` for Bedrock) is served first by the web server: the settings page shows its path and says it takes precedence.
* **Clean-up**: WordPress version, RSD, WLW, shortlink, REST API and oEmbed discovery links, previous/next links; feed links and emoji scripts as separate settings.
* **IndexNow**: published or updated public content sent to Bing and the other IndexNow engines (not Google), production only, noindex content skipped. Stays silent when Sobre Utilities sends.
* **Site verification**: paste the verification meta tags given by Google Search Console, Bing Webmaster Tools, Yandex, Pinterest or Facebook, for sites not verified through DNS. Only the codes of these known tags are kept, and the plugin writes the tags again itself on the home page: nothing pasted is output as is.
* **SEO column**: title and description length and noindex in content lists.

= Recommendations =

A column next to the settings lists a dozen WordPress settings worth checking on any site (search engines allowed, HTTPS, readable permalinks, site icon, tagline, pings, comments, default category, example contents, default sharing image), each marked done or to do, with a link to the right screen. They are checked by reading options, without any request or scan of the contents. Two more points are shown as advice only (Google Search Console and Bing, alternative text of images).

= Site hidden from search engines =

When Settings > Reading asks search engines not to index the site, a warning is shown on every admin screen to administrators, with a link to change it. Same when the home page or the posts page is set to noindex in its SEO settings.

= Home page =

A static home page uses its own SEO settings. A home page listing the latest posts keeps the WordPress title (site name and tagline) and uses the tagline as description.

= Import from Yoast SEO or Rank Math =

At the bottom of the Content tab, when data from Yoast SEO or Rank Math is found in the database (even with the plugin deactivated), a button imports the SEO title, meta description, noindex, nofollow and structured data type of each content. Title variables (title, site name, separator, excerpt, category) are replaced by their text; a title or description with another variable is skipped and the default applies. The other plugin's data is only read, and fields already set in Sobre SEO are kept. Large sites are imported in several clicks (about 15 seconds of work each), without any script. General settings are not imported.

= Export and import the settings =

At the bottom of the Content tab: download the settings of the five tabs as a JSON file, and import them on another site from the file or by pasting its content. Useful to copy the settings of a staging site, or to start a new site from another one. The file is read in memory and never kept on the server, and every value goes through the same checks as the settings form; post types and taxonomies missing on the new site are left out. Not in the file: the SEO data of each content (it travels with the contents) and the IndexNow key (each site has its own). After an import, a notice lists the settings that still point to the other site (default image, logo).

= Other SEO plugins =

When Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework or Slim SEO is active, Sobre SEO writes no title, description, robots, sharing tags, structured data or robots.txt (a notice says so). Only the clean-up, the attachment redirect and IndexNow keep working.

= External service =

The IndexNow setting, when enabled, sends the URL of each published or updated public content, the site host name and the site's IndexNow key to https://api.indexnow.org (IndexNow terms: https://www.indexnow.org/terms). Nothing is sent while the setting is off, or on sites that are not in production.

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
