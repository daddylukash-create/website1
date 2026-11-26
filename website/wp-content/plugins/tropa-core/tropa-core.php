<?php
/**
 * Plugin Name: Тропа — основа сайта
 * Description: Туры, выезды, направления, гиды, расписание, форма заявки, согласия на обработку персональных данных, аналитика, публикации в Telegram-канал. Работает вместе с плагином «Тропа — бронирование».
 * Version: 1.2.0
 * Requires at least: 6.3
 * Requires PHP: 8.0
 * Author: Тропа
 * Text Domain: tropa
 */

defined( 'ABSPATH' ) || exit;

define( 'TROPA_CORE_VERSION', '1.2.0' );
define( 'TROPA_CORE_FILE', __FILE__ );
define( 'TROPA_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'TROPA_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once TROPA_CORE_DIR . 'includes/helpers.php';
require_once TROPA_CORE_DIR . 'includes/i18n.php';
require_once TROPA_CORE_DIR . 'includes/post-types.php';
require_once TROPA_CORE_DIR . 'includes/meta.php';
require_once TROPA_CORE_DIR . 'includes/settings.php';
require_once TROPA_CORE_DIR . 'includes/schedule.php';
require_once TROPA_CORE_DIR . 'includes/forms.php';
require_once TROPA_CORE_DIR . 'includes/notify.php';
require_once TROPA_CORE_DIR . 'includes/telegram-channel.php';
require_once TROPA_CORE_DIR . 'includes/privacy.php';
require_once TROPA_CORE_DIR . 'includes/security.php';
require_once TROPA_CORE_DIR . 'includes/admin-leads.php';
require_once TROPA_CORE_DIR . 'includes/demo.php';

register_activation_hook( __FILE__, 'tropa_core_activate' );
register_deactivation_hook( __FILE__, 'tropa_core_deactivate' );

function tropa_core_activate() {
	tropa_register_post_types();
	tropa_install_roles();
	if ( ! wp_next_scheduled( 'tropa_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'tropa_daily' );
	}
	flush_rewrite_rules();
}

function tropa_core_deactivate() {
	wp_clear_scheduled_hook( 'tropa_daily' );
	flush_rewrite_rules();
}
