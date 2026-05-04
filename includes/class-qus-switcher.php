<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * User Switcher Feature Class.
 */
class QUS_Switcher {

	public function __construct() {
		add_action( 'admin_footer', array( $this, 'render_ui' ) );
		add_action( 'wp_footer', array( $this, 'render_ui' ) );
		add_action( 'wp_ajax_qus_search_users', array( $this, 'ajax_search_users' ) );
		add_action( 'wp_ajax_qus_switch_user', array( $this, 'ajax_switch_user' ) );
	}

	public function render_ui() {
		$enable_frontend = get_option( 'qus_enable_frontend', 0 );
		if ( ( ! is_admin() && ! $enable_frontend ) || ! QUS_Core::is_admin_or_switched() ) {
			return;
		}

		// Ensure admin template and user functions are available.
		if ( ! function_exists( 'wp_dropdown_roles' ) ) {
			require_once ABSPATH . 'wp-admin/includes/template.php';
		}
		if ( ! function_exists( 'get_editable_roles' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		$position = get_option( 'qus_button_position', 'left' );
		?>
		<div id="qus-wrapper" class="qus-pos-<?php echo esc_attr( $position ); ?>">
			<button id="qus-toggle-btn" title="<?php esc_attr_e( 'Quick User Switcher', 'quick-user-switcher' ); ?>">
				<span class="dashicons dashicons-admin-users"></span>
			</button>

			<div id="qus-popup" style="display: none;">
				<div class="qus-header">
					<h3><?php esc_html_e( 'Switch User', 'quick-user-switcher' ); ?></h3>
					<button id="qus-close-btn">&times;</button>
				</div>
				<div class="qus-body">
					<div class="qus-search-wrapper">
						<input type="text" id="qus-search-input" placeholder="<?php esc_attr_e( 'Search users...', 'quick-user-switcher' ); ?>">
						<select id="qus-role-filter">
							<option value=""><?php esc_html_e( 'All Roles', 'quick-user-switcher' ); ?></option>
							<?php wp_dropdown_roles(); ?>
						</select>
					</div>
					<div id="qus-user-list">
						<div class="qus-loading"><div class="qus-spinner"></div><span>Loading users...</span></div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public function ajax_search_users() {
		check_ajax_referer( 'qus_nonce', 'nonce' );

		if ( ! QUS_Core::is_admin_or_switched() ) {
			wp_send_json_error( 'Unauthorized' );
		}

		// Ensure admin functions are available for get_edit_user_link().
		if ( ! function_exists( 'get_edit_user_link' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		$search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$role   = isset( $_POST['role'] ) ? sanitize_text_field( wp_unslash( $_POST['role'] ) ) : '';

		$args = array(
			'number'  => 50, // Reduced from 100 for faster loading
			'orderby' => 'display_name',
			'order'   => 'ASC',
			'fields'  => array( 'ID', 'display_name', 'user_login', 'user_email' ), // Only get necessary fields
		);

		if ( ! empty( $search ) ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}

		if ( ! empty( $role ) ) {
			$args['role'] = $role;
		}

		$user_query = new WP_User_Query( $args );
		$users      = $user_query->get_results();

		if ( empty( $users ) ) {
			wp_send_json_success( '<p class="qus-no-results">' . esc_html__( 'No users found.', 'quick-user-switcher' ) . '</p>' );
		}

		// Cache user data to avoid get_userdata inside the loop.
		$user_ids = wp_list_pluck( $users, 'ID' );
		cache_users( $user_ids );

		ob_start();
		foreach ( $users as $user ) {
			$this->render_user_item( $user );
		}
		$html = ob_get_clean();

		wp_send_json_success( $html );
	}

	private function render_user_item( $user ) {
		$current_user_id = get_current_user_id();
		$is_current      = ( $current_user_id === (int) $user->ID );
		
		// Use cached data.
		$user_data = get_userdata( $user->ID );
		$roles     = $user_data ? $user_data->roles : array();
		?>
		<div class="qus-user-item <?php echo $is_current ? 'qus-is-current' : ''; ?>">
			<div class="qus-user-info">
				<span class="qus-user-name"><?php echo esc_html( $user->display_name ); ?> (<?php echo esc_html( $user->user_login ); ?>)</span>
				<span class="qus-user-email"><?php echo esc_html( $user->user_email ); ?></span>
				<span class="qus-user-role"><?php echo esc_html( implode( ', ', $roles ) ); ?></span>
			</div>
			<div class="qus-user-actions">
				<?php if ( ! $is_current ) : ?>
					<button class="qus-action-btn qus-switch" data-user-id="<?php echo esc_attr( $user->ID ); ?>" title="<?php esc_attr_e( 'Switch', 'quick-user-switcher' ); ?>">
						<span class="dashicons dashicons-randomize"></span>
					</button>
				<?php endif; ?>
				<a href="<?php echo esc_url( get_edit_user_link( $user->ID ) ); ?>" class="qus-action-btn qus-edit" title="<?php esc_attr_e( 'Edit', 'quick-user-switcher' ); ?>">
					<span class="dashicons dashicons-edit"></span>
				</a>
				<a href="<?php echo esc_url( get_author_posts_url( $user->ID ) ); ?>" class="qus-action-btn qus-view" target="_blank" title="<?php esc_attr_e( 'View', 'quick-user-switcher' ); ?>">
					<span class="dashicons dashicons-visibility"></span>
				</a>
			</div>
		</div>
		<?php
	}

	public function ajax_switch_user() {
		check_ajax_referer( 'qus_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized' );
		}

		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		if ( ! $user_id ) {
			wp_send_json_error( 'Invalid User ID' );
		}

		$original_user_id = get_current_user_id();
		QUS_Core::set_original_user_cookie( $original_user_id );
		QUS_Core::perform_switch( $user_id );

		wp_send_json_success( array( 'message' => 'Switched successfully', 'redirect' => admin_url() ) );
	}
}
