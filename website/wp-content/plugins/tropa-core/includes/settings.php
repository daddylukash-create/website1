<?php
/**
 * «Тропа → Настройки». Все значения хранятся в одной опции tropa_settings.
 * Плагин бронирования добавляет свои вкладки через фильтр tropa_settings_sections.
 */
defined( 'ABSPATH' ) || exit;

function tropa_settings_defaults() {
	return apply_filters(
		'tropa_settings_defaults',
		array(
			'brand_name'      => 'Крутая тропа',
			'brand_tagline'   => 'от прогулки до восхождения',
			'consent_version' => '1',
			'retention_days'  => 1095,
			'cookie_banner'   => 1,
		)
	);
}

function tropa_settings_sections() {
	$sections = array(
		'contacts' => array(
			'title'  => 'Контакты и реквизиты',
			'fields' => array(
				'brand_name'    => array( 'label' => 'Название', 'type' => 'text' ),
				'brand_tagline' => array( 'label' => 'Подпись под логотипом', 'type' => 'text' ),
				'phone'         => array( 'label' => 'Телефон', 'type' => 'text', 'placeholder' => '+7 900 000-00-00' ),
				'email'         => array( 'label' => 'Почта для клиентов', 'type' => 'email' ),
				'work_hours'    => array( 'label' => 'Часы работы', 'type' => 'text', 'placeholder' => 'Пн–Пт 10:00–19:00' ),
				'address'       => array( 'label' => 'Адрес офиса', 'type' => 'text' ),
				'telegram'      => array( 'label' => 'Telegram (ссылка)', 'type' => 'url', 'placeholder' => 'https://t.me/...' ),
				'whatsapp'      => array( 'label' => 'WhatsApp (номер)', 'type' => 'text', 'placeholder' => '79000000000' ),
				'max'           => array( 'label' => 'MAX (ссылка)', 'type' => 'url' ),
				'vk'            => array( 'label' => 'ВКонтакте (ссылка)', 'type' => 'url' ),
				'legal_name'    => array( 'label' => 'Юр. лицо / ИП', 'type' => 'text', 'placeholder' => 'ИП Иванов Иван Иванович' ),
				'legal_inn'     => array( 'label' => 'ИНН', 'type' => 'text' ),
				'legal_ogrn'    => array( 'label' => 'ОГРН / ОГРНИП', 'type' => 'text' ),
				'contacts_page' => array( 'label' => 'Страница «Контакты»', 'type' => 'page' ),
				'schedule_page' => array( 'label' => 'Страница «Расписание»', 'type' => 'page' ),
				'directions_page' => array( 'label' => 'Страница «Направления»', 'type' => 'page' ),
			),
		),
		'notify'   => array(
			'title'  => 'Уведомления',
			'fields' => array(
				'notify_emails'      => array( 'label' => 'Почта менеджеров', 'type' => 'text', 'help' => 'Можно несколько через запятую. Сюда приходят новые заявки с контактами клиента. Используйте российский почтовый сервис.' ),
				'telegram_bot_token' => array( 'label' => 'Telegram: токен бота', 'type' => 'password', 'help' => 'Необязательно. Создайте бота у @BotFather (команда /newbot) и вставьте выданный токен. В Telegram приходит только номер заявки и ссылка — без имени и телефона клиента.' ),
				'telegram_chat_id'   => array( 'label' => 'Telegram: ID чата', 'type' => 'text', 'help' => 'Добавьте бота в рабочий чат, напишите в чат любое сообщение и узнайте ID чата, например, через бота @getmyid_bot.' ),
			),
		),
		'privacy'  => array(
			'title'  => 'Персональные данные',
			'fields' => array(
				'policy_page'     => array( 'label' => 'Политика обработки ПДн', 'type' => 'page' ),
				'consent_page'    => array( 'label' => 'Согласие на обработку ПДн (отдельный документ)', 'type' => 'page' ),
				'cookie_page'     => array( 'label' => 'Политика cookie', 'type' => 'page' ),
				'consent_version' => array( 'label' => 'Версия текста согласия', 'type' => 'text', 'help' => 'Меняйте при каждой правке текста согласия: версия сохраняется в каждой заявке как доказательство, на какой текст согласился человек. Плашка cookie покажется посетителям заново.' ),
				'retention_days'  => array( 'label' => 'Срок хранения данных, дней', 'type' => 'number', 'help' => 'После этого срока имя, телефон, почта и комментарий в заявках удаляются автоматически. 1095 = 3 года.' ),
				'cookie_banner'   => array( 'label' => 'Показывать плашку cookie', 'type' => 'checkbox' ),
			),
		),
		'analytics' => array(
			'title'  => 'Аналитика и реклама',
			'fields' => array(
				'metrika_id'       => array( 'label' => 'Яндекс.Метрика: номер счётчика', 'type' => 'text', 'help' => 'Цели: lead_sent, booking_sent, custom_sent, phone_click, messenger_click, email_click, wizard_step_1…5. Используются и в Яндекс.Директе.' ),
				'metrika_webvisor' => array( 'label' => 'Включить Вебвизор', 'type' => 'checkbox', 'help' => 'Запись действий посетителей. По умолчанию выключено: Вебвизор может записывать то, что вводят в формы.' ),
				'ga_id'            => array( 'label' => 'Google Analytics 4: ID', 'type' => 'text', 'placeholder' => 'G-XXXXXXXXXX' ),
				'ga_enabled'       => array( 'label' => 'Включить Google Analytics', 'type' => 'checkbox', 'help' => 'Google передаёт данные за границу. Включайте только после уведомления Роскомнадзора о трансграничной передаче.' ),
				'vk_pixel_id'      => array( 'label' => 'Пиксель VK Рекламы: ID', 'type' => 'text' ),
			),
		),
		'antispam' => array(
			'title'  => 'Защита от спама',
			'fields' => array(
				'smartcaptcha_client' => array( 'label' => 'Яндекс SmartCaptcha: ключ клиента', 'type' => 'text', 'help' => 'Необязательно. Без капчи работают скрытое поле-ловушка, проверка времени и ограничение частоты отправки.' ),
				'smartcaptcha_server' => array( 'label' => 'Яндекс SmartCaptcha: ключ сервера', 'type' => 'password' ),
			),
		),
	);
	return apply_filters( 'tropa_settings_sections', $sections );
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Тропа', 'Тропа', 'manage_options', 'tropa', 'tropa_render_settings_page', 'dashicons-palmtree', 58 );
		add_submenu_page( 'tropa', 'Настройки', 'Настройки', 'manage_options', 'tropa', 'tropa_render_settings_page' );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'tropa_settings',
			'tropa_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'tropa_sanitize_settings',
			)
		);
	}
);

function tropa_sanitize_settings( $input ) {
	$current = get_option( 'tropa_settings', array() );
	$current = is_array( $current ) ? $current : array();
	$input   = is_array( $input ) ? $input : array();
	if ( ! isset( $input['_tab'] ) ) {
		return $input; // Программное сохранение (демо-данные): массив уже собран кодом.
	}
	$tab      = sanitize_key( $input['_tab'] );
	$sections = tropa_settings_sections();
	if ( ! isset( $sections[ $tab ] ) ) {
		return $current;
	}
	foreach ( $sections[ $tab ]['fields'] as $key => $f ) {
		$raw = $input[ $key ] ?? '';
		switch ( $f['type'] ) {
			case 'checkbox':
				$current[ $key ] = empty( $raw ) ? 0 : 1;
				break;
			case 'number':
			case 'page':
				$current[ $key ] = '' === $raw ? '' : absint( $raw );
				break;
			case 'email':
				$current[ $key ] = sanitize_email( $raw );
				break;
			case 'url':
				$current[ $key ] = esc_url_raw( $raw );
				break;
			case 'textarea':
				$current[ $key ] = sanitize_textarea_field( $raw );
				break;
			case 'password':
				if ( '' !== $raw ) {
					$current[ $key ] = sanitize_text_field( $raw );
				}
				break;
			case 'multicheck':
				$raw             = is_array( $raw ) ? array_map( 'sanitize_key', $raw ) : array();
				$current[ $key ] = array_values( array_intersect( $raw, array_keys( $f['options'] ) ) );
				break;
			case 'note':
				break;
			default:
				$current[ $key ] = sanitize_text_field( $raw );
		}
	}
	return $current;
}

function tropa_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$sections = tropa_settings_sections();
	$tab      = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '';
	if ( ! isset( $sections[ $tab ] ) ) {
		$tab = array_key_first( $sections );
	}
	$opts = get_option( 'tropa_settings', array() );
	$defaults = tropa_settings_defaults();
	?>
	<div class="wrap">
		<h1>Настройки сайта</h1>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $sections as $key => $s ) : ?>
				<a class="nav-tab <?php echo $key === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=tropa&tab=' . $key ) ); ?>"><?php echo esc_html( $s['title'] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<form method="post" action="options.php">
			<?php settings_fields( 'tropa_settings' ); ?>
			<input type="hidden" name="tropa_settings[_tab]" value="<?php echo esc_attr( $tab ); ?>">
			<table class="form-table" role="presentation">
				<?php
				foreach ( $sections[ $tab ]['fields'] as $key => $f ) :
					$name  = 'tropa_settings[' . $key . ']';
					$value = $opts[ $key ] ?? ( $defaults[ $key ] ?? '' );
					$ph    = isset( $f['placeholder'] ) ? ' placeholder="' . esc_attr( $f['placeholder'] ) . '"' : '';
					?>
					<tr>
						<th scope="row"><label for="tropa_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $f['label'] ); ?></label></th>
						<td>
							<?php
							switch ( $f['type'] ) {
								case 'checkbox':
									echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0">';
									echo '<label><input type="checkbox" id="tropa_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( ! empty( $value ), true, false ) . '> Да</label>';
									break;
								case 'page':
									wp_dropdown_pages(
										array(
											'name'              => esc_attr( $name ),
											'id'                => 'tropa_' . esc_attr( $key ),
											'selected'          => (int) $value,
											'show_option_none'  => '— не выбрана —',
											'option_none_value' => '',
										)
									);
									break;
								case 'textarea':
									echo '<textarea class="large-text" rows="8" id="tropa_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
									break;
								case 'password':
									echo '<input type="password" class="regular-text" autocomplete="new-password" id="tropa_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="" placeholder="' . ( $value ? 'сохранено — введите новый, чтобы заменить' : '' ) . '">';
									break;
								case 'multicheck':
									$value = is_array( $value ) ? $value : array( 'ru', 'en' );
									echo '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="">';
									foreach ( $f['options'] as $ok => $ol ) {
										$fixed = 'languages' === $key && 'ru' === $ok;
										echo '<label style="display:inline-block;min-width:180px;margin:0 12px 6px 0"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $ok ) . '"' . checked( $fixed || in_array( $ok, $value, true ), true, false ) . disabled( $fixed, true, false ) . '> ' . esc_html( $ol ) . '</label>';
									}
									break;
								case 'note':
									echo '<code>' . esc_html( (string) $value ) . '</code>';
									break;
								case 'number':
									echo '<input type="number" min="0" class="small-text" id="tropa_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '">';
									break;
								default:
									$type = in_array( $f['type'], array( 'email', 'url' ), true ) ? $f['type'] : 'text';
									echo '<input type="' . esc_attr( $type ) . '" class="regular-text" id="tropa_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '"' . $ph . '>';
							}
							if ( ! empty( $f['help'] ) ) {
								echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button( 'Сохранить' ); ?>
		</form>
	</div>
	<?php
}
