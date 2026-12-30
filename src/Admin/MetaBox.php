<?php
/**
 * SEO settings of a content: title, description, structured data type, noindex and nofollow. The sharing image is
 * the featured image.
 *
 * The meta are registered with WordPress (register_post_meta), so the REST API reads, checks and saves them.
 * In the edit screen: a meta box below the content (block editor: meta boxes area).
 */

namespace Sobre\SEO\Admin;

use Sobre\SEO\Settings;

defined('ABSPATH') || exit;

final class MetaBox {

	const NONCE = 'sobre_seo_meta_box';

	/** Post meta keys. */
	const TITLE = '_sobre_seo_title';
	const DESCRIPTION = '_sobre_seo_description';
	const NOINDEX = '_sobre_seo_noindex';
	const NOFOLLOW = '_sobre_seo_nofollow';
	const SCHEMA = '_sobre_seo_schema';

	public function __construct() {
		// Late on init: the post types of other plugins are registered by then
		add_action('init', [self::class, 'register_meta'], 20);

		if (is_admin()) {
			add_action('add_meta_boxes', [$this, 'add']);
			add_action('save_post', [$this, 'save'], 10, 2);
		}
	}

	/** Values allowed for the structured data type: '' = the default of the post type, 'none' = no schema. */
	private static function schema_values(): array {
		return array_merge(['', 'none'], array_values(array_filter(Settings::CONTENT_TYPES)));
	}

	public static function register_meta(): void {
		$meta = [
			self::TITLE => ['string', 'sanitize_text_field'],
			self::DESCRIPTION => ['string', 'sanitize_textarea_field'],
			self::NOINDEX => ['boolean', [self::class, 'sanitize_flag']],
			self::NOFOLLOW => ['boolean', [self::class, 'sanitize_flag']],
			self::SCHEMA => ['string', [self::class, 'sanitize_schema']],
		];

		foreach (Settings::post_types() as $type) {
			foreach ($meta as $key => [$value_type, $sanitize]) {
				$schema = ['context' => ['edit']];
				if ($key === self::SCHEMA) {
					$schema['enum'] = self::schema_values();
				}
				register_post_meta($type, $key, [
					'type' => $value_type,
					'single' => true,
					'show_in_rest' => ['schema' => $schema],
					'sanitize_callback' => $sanitize,
					// Protected meta (leading underscore): whoever can edit the content can edit its SEO settings
					'auth_callback' => function ($allowed, $meta_key, $post_id, $user_id) {
						return user_can($user_id, 'edit_post', $post_id);
					},
				]);
			}
		}
	}

	/** Checkbox stored as '1', or '' when unchecked. */
	public static function sanitize_flag($value): string {
		return rest_sanitize_boolean($value) ? '1' : '';
	}

	/** A known structured data type, or '' (the default of the post type). */
	public static function sanitize_schema($value): string {
		$value = is_string($value) ? $value : '';

		return in_array($value, self::schema_values(), true) ? $value : '';
	}

	public function add(): void {
		foreach (Settings::post_types() as $type) {
			add_meta_box('sobre-seo', __('Sobre SEO', 'sobre-seo'), [$this, 'render'], $type, 'normal', 'high');
		}
	}

	/** Length shown after saving: "52 characters (ideal: 50 to 60)". */
	private static function length_hint(string $value, int $min, int $max): string {
		if ($value === '') {
			/* translators: 1: minimum length, 2: maximum length */
			return sprintf(__('Empty: the default is used. Ideal: %1$d to %2$d characters.', 'sobre-seo'), $min, $max);
		}

		/* translators: 1: current length, 2: minimum length, 3: maximum length */
		return sprintf(_n('%1$d character (ideal: %2$d to %3$d).', '%1$d characters (ideal: %2$d to %3$d).', mb_strlen($value), 'sobre-seo'), mb_strlen($value), $min, $max);
	}

	public function render($post): void {
		wp_nonce_field(self::NONCE, self::NONCE);
		$title = (string) get_post_meta($post->ID, self::TITLE, true);
		$description = (string) get_post_meta($post->ID, self::DESCRIPTION, true);
		?>
		<p>
			<label for="sobre-seo-title"><strong><?php esc_html_e('SEO title', 'sobre-seo'); ?></strong></label><br>
			<input type="text" id="sobre-seo-title" class="widefat" name="sobre_seo_title" value="<?php echo esc_attr($title); ?>" placeholder="<?php echo esc_attr(get_the_title($post)); ?>">
			<span class="description"><?php echo esc_html(self::length_hint($title, 50, 60)); ?></span>
		</p>
		<p>
			<label for="sobre-seo-description"><strong><?php esc_html_e('Meta description', 'sobre-seo'); ?></strong></label><br>
			<textarea id="sobre-seo-description" class="widefat" rows="4" name="sobre_seo_description"><?php echo esc_textarea($description); ?></textarea>
			<span class="description"><?php echo esc_html(self::length_hint($description, 120, 155)); ?> <?php esc_html_e('Empty: the excerpt, or the beginning of the content.', 'sobre-seo'); ?></span>
		</p>
		<?php
		$own = (string) get_post_meta($post->ID, self::SCHEMA, true);
		$labels = Settings::content_type_labels();
		$default = (string) (((array) Settings::get('schema_post_types'))[$post->post_type] ?? '');
		?>
		<p>
			<label for="sobre-seo-schema"><strong><?php esc_html_e('Structured data', 'sobre-seo'); ?></strong></label><br>
			<select id="sobre-seo-schema" class="widefat" name="sobre_seo_schema">
				<option value="" <?php selected($own, ''); ?>><?php echo esc_html(sprintf(/* translators: %s: type set for the post type */ __('Default: %s', 'sobre-seo'), $labels[$default] ?? $labels[''])); ?></option>
				<option value="none" <?php selected($own, 'none'); ?>><?php echo esc_html($labels['']); ?></option>
				<?php foreach ($labels as $value => $label) : ?>
					<?php if ($value !== '') : ?>
						<option value="<?php echo esc_attr($value); ?>" <?php selected($own, $value); ?>><?php echo esc_html($label); ?></option>
					<?php endif; ?>
				<?php endforeach; ?>
			</select>
			<?php if (!Settings::get('schema')) : ?>
				<span class="description"><?php esc_html_e('Structured data is disabled in the settings.', 'sobre-seo'); ?></span>
			<?php endif; ?>
		</p>
		<p>
			<label><input type="checkbox" name="sobre_seo_noindex" value="1" <?php checked(get_post_meta($post->ID, self::NOINDEX, true), '1'); ?>> <?php esc_html_e('Hide from search engines (noindex)', 'sobre-seo'); ?></label><br>
			<label><input type="checkbox" name="sobre_seo_nofollow" value="1" <?php checked(get_post_meta($post->ID, self::NOFOLLOW, true), '1'); ?>> <?php esc_html_e('Do not follow its links (nofollow)', 'sobre-seo'); ?></label>
		</p>
		<?php
	}

	public function save($post_id, $post): void {
		if (!isset($_POST[self::NONCE]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE])), self::NONCE)) {
			return;
		}
		if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) {
			return;
		}
		if (!in_array($post->post_type, Settings::post_types(), true)) {
			return;
		}

		// The registered sanitize callbacks run again when the meta are saved
		$values = [
			self::TITLE => sanitize_text_field(wp_unslash($_POST['sobre_seo_title'] ?? '')),
			self::DESCRIPTION => sanitize_textarea_field(wp_unslash($_POST['sobre_seo_description'] ?? '')),
			self::NOINDEX => empty($_POST['sobre_seo_noindex']) ? '' : '1',
			self::NOFOLLOW => empty($_POST['sobre_seo_nofollow']) ? '' : '1',
		];
		$schema = sanitize_key(wp_unslash($_POST['sobre_seo_schema'] ?? ''));
		$values[self::SCHEMA] = $schema === 'none' ? 'none' : (string) (array_values(array_filter(Settings::CONTENT_TYPES, function ($type) use ($schema) {
			return $type !== '' && strtolower($type) === $schema;
		}))[0] ?? '');

		// Empty value = no meta row
		foreach ($values as $key => $value) {
			if ($value === '') {
				delete_post_meta($post_id, $key);
			} else {
				update_post_meta($post_id, $key, $value);
			}
		}
	}
}
