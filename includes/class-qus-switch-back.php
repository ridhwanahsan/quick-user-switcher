<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Switch Back Feature Class.
 */
class QUS_Switch_Back {

	public function __construct() {
		add_action( 'wp_ajax_qus_switch_back', array( $this, 'ajax_switch_back' ) );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
		add_action( 'wp_footer', array( $this, 'render_notice' ) );
	}

	public function render_notice() {
		$original_user_id = QUS_Core::get_original_user_id();
		if ( ! $original_user_id || get_current_user_id() === $original_user_id ) {
			return;
		}

		$current_user = wp_get_current_user();
		?>
		<div class="qus-switch-back-notice">
			<span>
				<?php
				printf( 
					/* translators: %s: user display name */
					esc_html__( 'You are logged in as %s.', 'quick-user-switcher' ), 
					'<strong>' . esc_html( $current_user->display_name ) . '</strong>' 
				); ?>
			</span>
			<button id="qus-switch-back-btn" class="button button-primary">
				<?php esc_html_e( 'Switch Back', 'quick-user-switcher' ); ?>
			</button>
		</div>
		<script>
			document.addEventListener('DOMContentLoaded', function() {
				var btn = document.getElementById('qus-switch-back-btn');
				if (btn && typeof qusData !== 'undefined') {
					btn.addEventListener('click', function() {
						jQuery.post(qusData.ajaxUrl, {
							action: 'qus_switch_back',
							nonce: qusData.nonce
						}, function(response) {
							if (response.success) {
								window.location.href = response.data.redirect;
							}
						});
					});
				}
			});
		</script>
		<?php
	}

	public function ajax_switch_back() {
		check_ajax_referer( 'qus_nonce', 'nonce' );

		$original_user_id = QUS_Core::get_original_user_id();
		if ( ! $original_user_id ) {
			wp_send_json_error( 'No original user found' );
		}

		QUS_Core::clear_original_user_cookie();
		QUS_Core::perform_switch( $original_user_id );

		wp_send_json_success( array( 'message' => 'Switched back successfully', 'redirect' => admin_url() ) );
	}
}
