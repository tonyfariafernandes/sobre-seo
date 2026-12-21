<?php
/**
 * Export of the settings to a JSON file, and import from a file or pasted text: to copy the settings from a
 * staging site, or to start a new site from the settings of another one.
 * The file is read in memory and never saved on the server; every value goes through the same checks as the
 * settings form. The IndexNow key is not exported: each site has its own.
 */

namespace Sobre\SEO\Admin;

use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class Transfer {

	const EXPORT = 'sobre_seo_export';
	const IMPORT = 'sobre_seo_import_settings';

	/** Largest file accepted, in bytes: the settings weigh a few kilobytes. */
	const MAX_SIZE = 200000;

	public static function export(): void {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You are not allowed to do this.', 'sobre-seo'), 403);
		}
		check_admin_referer(self::EXPORT);
		$data = [
			'plugin' => 'sobre-seo',
			'version' => SOBRE_SEO_VERSION,
			'site' => home_url('/'),
			'date' => gmdate('c'),
			'settings' => Settings::all(),
		];
		$host = sanitize_file_name((string) wp_parse_url(home_url(), PHP_URL_HOST));
		nocache_headers();
		header('Content-Type: application/json; charset=utf-8');
		header('Content-Disposition: attachment; filename="sobre-seo-' . $host . '-' . gmdate('Ymd') . '.json"');
		echo wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		exit;
	}

	/** Settings read from the sent file or the pasted text, or an error code. */
	private static function read() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in import()
		$json = '';
		$file = $_FILES['sobre_seo_file'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only its temporary path and size are used
		if (is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
			if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || (int) $file['size'] > self::MAX_SIZE) {
				return 'file';
			}
			$json = (string) file_get_contents($file['tmp_name']); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- uploaded file read in memory, never kept
		} else {
			$json = (string) wp_unslash($_POST['sobre_seo_json'] ?? ''); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded below, each value sanitized by Settings::sanitize
		}
		// phpcs:enable
		if (trim($json) === '' || strlen($json) > self::MAX_SIZE) {
			return 'empty';
		}
		$data = json_decode($json, true);
		if (!is_array($data) || ($data['plugin'] ?? '') !== 'sobre-seo' || !is_array($data['settings'] ?? null)) {
			return 'format';
		}

		return $data['settings'];
	}

	public static function import(): void {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You are not allowed to do this.', 'sobre-seo'), 403);
		}
		check_admin_referer(self::IMPORT);
		$settings = self::read();
		$result = 'error-' . (is_string($settings) ? $settings : '');
		if (is_array($settings)) {
			// Known keys only, then the same checks as the settings form
			$settings = array_intersect_key($settings, Settings::defaults());
			update_option(Settings::OPTION, Settings::sanitize($settings));
			Settings::flush();
			$result = 'imported';
		}
		wp_safe_redirect(add_query_arg('sobre-seo-settings', $result, admin_url('options-general.php?page=' . SettingsPage::PAGE . '&tab=content')));
		exit;
	}

	/** Addresses of the settings that point to another site (default image, logo). */
	private static function foreign_urls(): array {
		$host = wp_parse_url(home_url(), PHP_URL_HOST);
		$labels = ['default_image' => __('Default sharing image', 'sobre-seo'), 'schema_logo' => __('Logo', 'sobre-seo')];
		$foreign = [];
		foreach ($labels as $key => $label) {
			$url = (string) Settings::get($key);
			if ($url !== '' && wp_parse_url($url, PHP_URL_HOST) !== $host) {
				$foreign[] = $label;
			}
		}

		return $foreign;
	}

	public static function render(): void {
		$result = sanitize_key(wp_unslash($_GET['sobre-seo-settings'] ?? '')); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- report of a redirect
		$errors = [
			'error-file' => __('The file could not be read (too large, or sending failed).', 'sobre-seo'),
			'error-empty' => __('Choose a file or paste its content.', 'sobre-seo'),
			'error-format' => __('This is not a Sobre SEO settings file.', 'sobre-seo'),
		];
		?>
		<div class="postbox">
		<div class="postbox-header"><h2 class="hndle is-non-sortable"><?php esc_html_e('Export and import the settings', 'sobre-seo'); ?></h2></div>
		<div class="inside">
		<?php if ($result === 'imported') : ?>
			<div class="notice notice-success inline"><p>
				<?php esc_html_e('Settings imported. Post types and taxonomies that do not exist on this site were left out.', 'sobre-seo'); ?>
				<?php
				$foreign = self::foreign_urls();
				if ($foreign) {
					echo ' ';
					/* translators: %s: names of settings */
					printf(esc_html__('Check these settings, which point to another site: %s.', 'sobre-seo'), esc_html(implode(', ', $foreign)));
				}
				?>
			</p></div>
		<?php elseif (isset($errors[$result])) : ?>
			<div class="notice notice-error inline"><p><?php echo esc_html($errors[$result]); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e('To copy the settings of the five tabs from a staging site, or to start a new site from the settings of another one. The SEO title, description and robots of each content are not in this file: they travel with the contents. The IndexNow key is not exported either: each site has its own.', 'sobre-seo'); ?></p>
		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr(self::EXPORT); ?>">
			<?php wp_nonce_field(self::EXPORT); ?>
			<p><?php submit_button(__('Download the settings (.json)', 'sobre-seo'), 'secondary', 'submit', false); ?></p>
		</form>
		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="<?php echo esc_attr(self::IMPORT); ?>">
			<?php wp_nonce_field(self::IMPORT); ?>
			<p>
				<label for="sobre-seo-file"><strong><?php esc_html_e('Settings file', 'sobre-seo'); ?></strong></label><br>
				<input type="file" id="sobre-seo-file" name="sobre_seo_file" accept=".json,application/json">
			</p>
			<p>
				<label for="sobre-seo-json"><?php esc_html_e('Or paste the content of the file', 'sobre-seo'); ?></label><br>
				<textarea id="sobre-seo-json" class="large-text code" rows="5" spellcheck="false" name="sobre_seo_json" placeholder="{&quot;plugin&quot;: &quot;sobre-seo&quot;, ...}"></textarea>
			</p>
			<p class="description"><?php esc_html_e('The current settings of this site are replaced. Every value goes through the same checks as the settings form, and the file is never kept on the server.', 'sobre-seo'); ?></p>
			<p><?php submit_button(__('Import the settings', 'sobre-seo'), 'secondary', 'submit', false); ?></p>
		</form>
		</div>
		</div>
		<?php
	}
}
