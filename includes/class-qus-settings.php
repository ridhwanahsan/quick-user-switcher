<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings Management Class.
 */
class QUS_Settings {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	public function add_admin_menu() {
		add_options_page(
			__( 'Quick User Switcher Settings', 'quick-user-switcher' ),
			__( 'Quick User Switcher', 'quick-user-switcher' ),
			'manage_options',
			'quick-user-switcher',
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings() {
		register_setting( 'qus_settings_group', 'qus_enable_shortcut', array(
			'type'              => 'boolean',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default'           => true,
		) );

		register_setting( 'qus_settings_group', 'qus_enable_frontend', array(
			'type'              => 'boolean',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default'           => false,
		) );

		register_setting( 'qus_settings_group', 'qus_button_position', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => 'left',
		) );
	}

	public function render_settings_page() {
		$position = get_option( 'qus_button_position', 'left' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Quick User Switcher Settings', 'quick-user-switcher' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'qus_settings_group' );
				do_settings_sections( 'qus_settings_group' );
				?>
				<table class="form-table">
					<tr valign="top">
						<th scope="row"><?php esc_html_e( 'Button Position', 'quick-user-switcher' ); ?></th>
						<td>
							<select name="qus_button_position">
								<option value="left" <?php selected( $position, 'left' ); ?>><?php esc_html_e( 'Bottom Left', 'quick-user-switcher' ); ?></option>
								<option value="right" <?php selected( $position, 'right' ); ?>><?php esc_html_e( 'Bottom Right', 'quick-user-switcher' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Select the position of the floating button.', 'quick-user-switcher' ); ?></p>
						</td>
					</tr>
					<tr valign="top">
						<th scope="row"><?php esc_html_e( 'Keyboard Shortcut', 'quick-user-switcher' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="qus_enable_shortcut" value="1" <?php checked( get_option( 'qus_enable_shortcut', 1 ), 1 ); ?> />
								<?php esc_html_e( 'Enable Ctrl + Shift + S shortcut to open switcher.', 'quick-user-switcher' ); ?>
							</label>
						</td>
					</tr>
					<tr valign="top">
						<th scope="row"><?php esc_html_e( 'Frontend Support', 'quick-user-switcher' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="qus_enable_frontend" value="1" <?php checked( get_option( 'qus_enable_frontend', 0 ), 1 ); ?> />
								<?php esc_html_e( 'Show switcher floating button on the frontend (for admins).', 'quick-user-switcher' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
