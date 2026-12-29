<?php
/**
 * Plugin Name:       Sobre SEO
 * Plugin URI:        https://github.com/tonyfariafernandes/sobre-seo
 * Description:       Lightweight SEO, nothing more: title, description and robots per content, sharing tags, home page, basic structured data, archives and search out of the index, virtual robots.txt, head clean-up and IndexNow.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Tony Faria-Fernandes
 * Author URI:        https://adoptunsite.fr/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sobre-seo
 * Domain Path:       /languages
 */

defined('ABSPATH') || exit;

define('SOBRE_SEO_VERSION', '1.1.0');
define('SOBRE_SEO_FILE', __FILE__);
define('SOBRE_SEO_DIR', __DIR__);

spl_autoload_register(function ($class) {
	$prefix = 'Sobre\\SEO\\';
	// Valid class names of this plugin only: class_exists() may receive any string
	if (strncmp($class, $prefix, strlen($prefix)) !== 0 || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $class)) {
		return;
	}
	$file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
	if (is_file($file)) {
		require $file;
	}
});

add_action('plugins_loaded', ['Sobre\\SEO\\Plugin', 'boot']);
