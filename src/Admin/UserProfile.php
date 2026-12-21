<?php
/**
 * "Public profiles" field in the user profile (LinkedIn, GitHub, personal site...): the author of an article is
 * linked to them in the structured data (sameAs).
 */

namespace Sobre\SEO\Admin;

defined('ABSPATH') || exit;

final class UserProfile {

	const META = 'sobre_seo_same_as';

	public function __construct() {
		add_action('show_user_profile', [$this, 'render']);
		add_action('edit_user_profile', [$this, 'render']);
		add_action('personal_options_update', [$this, 'save']);
		add_action('edit_user_profile_update', [$this, 'save']);
	}

	public function render($user): void {
		?>
		<h2><?php esc_html_e('Sobre SEO', 'sobre-seo'); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="sobre-seo-same-as"><?php esc_html_e('Public profiles', 'sobre-seo'); ?></label></th>
				<td>
					<textarea id="sobre-seo-same-as" class="regular-text" rows="3" name="sobre_seo_same_as" placeholder="https://www.linkedin.com/in/..."><?php echo esc_textarea((string) get_user_meta($user->ID, self::META, true)); ?></textarea>
					<p class="description"><?php esc_html_e('One address per line (LinkedIn, GitHub, personal site...). The articles you sign are linked to these profiles in the structured data, which helps search engines and AI assistants know who wrote them.', 'sobre-seo'); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	public function save($user_id): void {
		// The profile form is protected by WordPress's own nonce (update-user_<id>)
		if (!current_user_can('edit_user', $user_id) || !check_admin_referer('update-user_' . $user_id)) {
			return;
		}
		$lines = preg_split('/\R/', (string) wp_unslash($_POST['sobre_seo_same_as'] ?? '')); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each line goes through esc_url_raw
		$urls = array_values(array_unique(array_filter(array_map(function ($url) {
			return esc_url_raw(trim($url), ['http', 'https']);
		}, $lines))));
		if ($urls) {
			update_user_meta($user_id, self::META, implode("\n", $urls));
		} else {
			delete_user_meta($user_id, self::META);
		}
	}
}
