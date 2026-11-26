<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php echo esc_html( tropa__( 'Перейти к содержимому' ) ); ?></a>

<header class="site-header">
	<div class="container site-header__inner">
		<?php tropa_logo(); ?>
		<nav class="main-nav" id="main-nav" aria-label="<?php echo esc_attr( tropa__( 'Главное меню' ) ); ?>">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
			} else {
				echo '<ul>';
				echo '<li><a href="' . esc_url( tropa_schedule_url() ) . '">' . esc_html( tropa__( 'Расписание' ) ) . '</a></li>';
				echo '<li><a href="' . esc_url( get_post_type_archive_link( 'tropa_tour' ) ) . '">' . esc_html( tropa__( 'Туры' ) ) . '</a></li>';
				echo '<li><a href="' . esc_url( get_post_type_archive_link( 'tropa_guide' ) ) . '">' . esc_html( tropa__( 'Команда' ) ) . '</a></li>';
				echo '<li><a href="' . esc_url( tropa_contacts_url() ) . '">' . esc_html( tropa__( 'Контакты' ) ) . '</a></li>';
				echo '</ul>';
			}
			?>
		</nav>
		<div class="header-actions">
			<?php $phone = tropa_theme_opt( 'phone' ); ?>
			<?php if ( $phone ) : ?>
				<a class="header-phone" href="<?php echo esc_attr( tropa_phone_href( $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a>
			<?php endif; ?>
			<?php echo function_exists( 'tropa_language_switcher' ) ? tropa_language_switcher() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- Экранировано внутри. ?>
			<button class="icon-btn theme-toggle" type="button" aria-label="<?php echo esc_attr( tropa__( 'Переключить тему' ) ); ?>" aria-pressed="false">
				<?php echo tropa_icon( 'moon' ) . tropa_icon( 'sun' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
			</button>
			<a class="btn btn--accent btn--sm" href="<?php echo esc_url( tropa_schedule_url() ); ?>"><?php echo esc_html( tropa__( 'Выбрать тур' ) ); ?></a>
			<button class="icon-btn menu-toggle" type="button" aria-controls="main-nav" aria-expanded="false" aria-label="<?php echo esc_attr( tropa__( 'Меню' ) ); ?>">
				<?php echo tropa_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</button>
		</div>
	</div>
</header>
