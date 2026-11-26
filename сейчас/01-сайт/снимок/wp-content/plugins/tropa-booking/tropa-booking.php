<?php
/**
 * Plugin Name: Тропа — бронирование
 * Description: Бронирование из календаря со статусами (предварительная → предоплата → оплачено), подсчёт мест, лист ожидания, письма клиентам, конструктор индивидуального тура, новости, сводка для менеджера, кабинет гида. Требует плагин «Тропа — основа сайта».
 * Version: 1.2.0
 * Requires at least: 6.3
 * Requires PHP: 8.0
 * Requires Plugins: tropa-core
 * Author: Тропа
 * Text Domain: tropa
 */

defined( 'ABSPATH' ) || exit;

define( 'TROPA_BOOKING_VERSION', '1.2.1' );
define( 'TROPA_BOOKING_DIR', plugin_dir_path( __FILE__ ) );
define( 'TROPA_BOOKING_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'plugins_loaded',
	function () {
		if ( ! function_exists( 'tropa_opt' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>Плагину «Тропа — бронирование» нужен включённый плагин «Тропа — основа сайта».</p></div>';
				}
			);
			return;
		}
		foreach ( array( 'statuses', 'post-types', 'settings', 'seats', 'booking', 'booking-form', 'payments', 'admin-bookings', 'admin-departure', 'dashboard', 'cron', 'wizard', 'news', 'guide-portal', 'privacy', 'demo' ) as $file ) {
			require_once TROPA_BOOKING_DIR . 'includes/' . $file . '.php';
		}
	},
	5
);

register_activation_hook(
	__FILE__,
	function () {
		if ( ! function_exists( 'tropa_opt' ) ) {
			return;
		}
		require_once TROPA_BOOKING_DIR . 'includes/post-types.php';
		tropa_booking_register_post_types();
		tropa_booking_install_roles();
		if ( ! wp_next_scheduled( 'tropa_booking_hourly' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'tropa_booking_hourly' );
		}
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'tropa_booking_hourly' );
	}
);
