<?php
/**
 * Тексты главной страницы: «Внешний вид → Настроить → Главная страница».
 */
defined( 'ABSPATH' ) || exit;

function tropa_home_defaults() {
	return array(
		'hero_eyebrow' => 'Крутая тропа · от прогулки до восхождения',
		'hero_title'   => 'Не по прямой.',
		'hero_accent'  => 'Мы знаем дорогу.',
		'hero_lead'    => 'Подмосковье, Кавказ, Эльбрус, Дагестан, Алтай, Байкал и Камчатка — с опытными гидами, в маленьких группах и без сюрпризов в цене.',
		'hero_image'   => '',
		'hero_video'   => '',
		'stat1_value'  => 'от 1 дня',
		'stat1_label'  => 'до восхождения',
		'stat2_value'  => '4 800+',
		'stat2_label'  => 'участников',
		'stat3_value'  => 'до 12',
		'stat3_label'  => 'человек в группе',
		'stat4_value'  => '4,9 ★',
		'stat4_label'  => 'средняя оценка',
		'feature1_title' => 'Безопасность прежде всего',
		'feature1_text'  => 'Сертифицированные гиды, спутниковая связь, аптечка и страховка на каждом маршруте.',
		'feature2_title' => 'Маленькие группы',
		'feature2_text'  => 'До 12 человек. Гид знает каждого по имени и успевает помочь всем.',
		'feature3_title' => 'Честная цена',
		'feature3_text'  => 'В каждом туре — понятный список «включено / не включено». Никаких доплат на месте.',
		'feature4_title' => 'Комфорт после маршрута',
		'feature4_text'  => 'Хорошие отели, баня, вкусная еда и трансферы — отдыхаете, а не выживаете.',
		'reviews'        => "Первое восхождение в 42 года. Гид так выстроил акклиматизацию, что на вершине я не умирала, а плакала от красоты. | Елена, Москва · Эльбрус\nБрали тур на компанию из 8 коллег. Всё организовано до мелочей: трансфер, отели, баня. Уже выбираем Камчатку. | Дмитрий, Санкт-Петербург · Алтай\nЛёд Байкала — это космос. Отдельное спасибо за тёплую одежду в аренду и горячий чай на льду. | Ирина, Казань · Байкал",
		'reviews_link'   => '',
	);
}

/** Тексты главной, у которых бывает перевод (картинка, видео и ссылка общие для всех языков). */
function tropa_home_translatable_keys() {
	return array_diff( array_keys( tropa_home_defaults() ), array( 'hero_image', 'hero_video', 'reviews_link' ) );
}

function tropa_home( $key ) {
	$d     = tropa_home_defaults();
	$value = get_theme_mod( 'tropa_' . $key, $d[ $key ] ?? '' );
	if ( function_exists( 'tropa_i18n_active' ) && tropa_i18n_active() && in_array( $key, tropa_home_translatable_keys(), true ) ) {
		$tr = (string) get_theme_mod( 'tropa_' . $key . '_' . tropa_lang(), '' );
		return '' !== trim( $tr ) ? $tr : tropa__( $value );
	}
	return $value;
}

add_action(
	'customize_register',
	function ( $wp_customize ) {
		$wp_customize->add_section( 'tropa_home', array( 'title' => 'Главная страница', 'priority' => 30 ) );
		$labels = array(
			'hero_eyebrow' => 'Надзаголовок',
			'hero_title'   => 'Заголовок',
			'hero_accent'  => 'Выделенная часть заголовка',
			'hero_lead'    => 'Текст под заголовком',
			'hero_video'   => 'Видео на первом экране (ссылка на mp4, необязательно)',
			'stat1_value'  => 'Цифра 1', 'stat1_label' => 'Подпись 1',
			'stat2_value'  => 'Цифра 2', 'stat2_label' => 'Подпись 2',
			'stat3_value'  => 'Цифра 3', 'stat3_label' => 'Подпись 3',
			'stat4_value'  => 'Цифра 4', 'stat4_label' => 'Подпись 4',
			'feature1_title' => 'Преимущество 1', 'feature1_text' => 'Текст 1',
			'feature2_title' => 'Преимущество 2', 'feature2_text' => 'Текст 2',
			'feature3_title' => 'Преимущество 3', 'feature3_text' => 'Текст 3',
			'feature4_title' => 'Преимущество 4', 'feature4_text' => 'Текст 4',
			'reviews'      => 'Отзывы: каждый с новой строки, «Текст | Автор»',
			'reviews_link' => 'Ссылка «Ещё отзывы» (например, ВКонтакте)',
		);
		$defaults = tropa_home_defaults();
		foreach ( $labels as $key => $label ) {
			$is_long = in_array( $key, array( 'hero_lead', 'reviews' ), true ) || str_ends_with( $key, '_text' );
			$is_url  = in_array( $key, array( 'hero_video', 'reviews_link' ), true );
			$wp_customize->add_setting(
				'tropa_' . $key,
				array(
					'default'           => $defaults[ $key ],
					'sanitize_callback' => $is_url ? 'esc_url_raw' : ( $is_long ? 'sanitize_textarea_field' : 'sanitize_text_field' ),
				)
			);
			$wp_customize->add_control(
				'tropa_' . $key,
				array(
					'label'   => $label,
					'section' => 'tropa_home',
					'type'    => $is_long ? 'textarea' : ( $is_url ? 'url' : 'text' ),
				)
			);
		}
		if ( function_exists( 'tropa_languages' ) ) {
			foreach ( tropa_languages() as $code => $lang ) {
				if ( 'ru' === $code ) {
					continue;
				}
				$section = 'tropa_home_' . $code;
				$wp_customize->add_section(
					$section,
					array(
						'title'       => 'Главная страница — ' . $lang['name'],
						'priority'    => 31,
						'description' => 'Тексты главной на этом языке. Пустое поле — покажется стандартный перевод (если текст не меняли) или русский текст.',
					)
				);
				foreach ( tropa_home_translatable_keys() as $key ) {
					$is_long = in_array( $key, array( 'hero_lead', 'reviews' ), true ) || str_ends_with( $key, '_text' );
					$wp_customize->add_setting( 'tropa_' . $key . '_' . $code, array( 'default' => '', 'sanitize_callback' => $is_long ? 'sanitize_textarea_field' : 'sanitize_text_field' ) );
					$wp_customize->add_control(
						'tropa_' . $key . '_' . $code,
						array(
							'label'   => $labels[ $key ] ?? $key,
							'section' => $section,
							'type'    => $is_long ? 'textarea' : 'text',
						)
					);
				}
			}
		}
		$wp_customize->add_setting( 'tropa_hero_image', array( 'default' => '', 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'tropa_hero_image',
				array(
					'label'     => 'Фото на первом экране',
					'section'   => 'tropa_home',
					'mime_type' => 'image',
					'priority'  => 5,
				)
			)
		);
	}
);
