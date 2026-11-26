<?php
defined( 'ABSPATH' ) || exit;
$brand  = tropa_brand();
$phone  = tropa_theme_opt( 'phone' );
$email  = tropa_theme_opt( 'email' );
$legal  = array_filter( array( tropa_theme_opt( 'legal_name' ), tropa_theme_opt( 'legal_inn' ) ? tropa__( 'ИНН' ) . ' ' . tropa_theme_opt( 'legal_inn' ) : '', tropa_theme_opt( 'legal_ogrn' ) ? tropa__( 'ОГРН' ) . ' ' . tropa_theme_opt( 'legal_ogrn' ) : '' ) );
$docs   = array(
	'policy_page'  => tropa__( 'Политика обработки ПДн' ),
	'consent_page' => tropa__( 'Согласие на обработку ПДн' ),
	'cookie_page'  => tropa__( 'Политика cookie' ),
	'offer_page'   => tropa__( 'Условия бронирования' ),
);
?>
<footer class="site-footer">
	<div class="container">
		<div class="footer-grid">
			<div>
				<?php tropa_logo(); ?>
				<p class="site-footer__about"><?php echo esc_html( get_bloginfo( 'description' ) ? tropa__( get_bloginfo( 'description' ) ) : tropa__( 'Походы, восхождения и активные туры по России.' ) ); ?></p>
				<?php if ( tropa_theme_opt( 'tg_channel_url' ) ) : ?>
					<a class="btn btn--sm btn--tg" href="<?php echo esc_url( tropa_theme_opt( 'tg_channel_url' ) ); ?>" target="_blank" rel="noopener"><?php echo tropa_icon( 'tg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( tropa__( 'Наш канал в Telegram' ) ); ?></a>
				<?php endif; ?>
			</div>
			<div>
				<h2 class="site-footer__title"><?php echo esc_html( tropa__( 'Туры' ) ); ?></h2>
				<ul>
					<li><a href="<?php echo esc_url( tropa_schedule_url() ); ?>"><?php echo esc_html( tropa__( 'Расписание' ) ); ?></a></li>
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'tropa_tour' ) ); ?>"><?php echo esc_html( tropa__( 'Все туры' ) ); ?></a></li>
					<?php if ( tropa_wizard_url() ) : ?><li><a href="<?php echo esc_url( tropa_wizard_url() ); ?>"><?php echo esc_html( tropa__( 'Индивидуальный тур' ) ); ?></a></li><?php endif; ?>
				</ul>
			</div>
			<div>
				<h2 class="site-footer__title"><?php echo esc_html( tropa__( 'Клуб' ) ); ?></h2>
				<ul>
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'tropa_guide' ) ); ?>"><?php echo esc_html( tropa__( 'Команда' ) ); ?></a></li>
					<?php if ( tropa_news_url() ) : ?><li><a href="<?php echo esc_url( tropa_news_url() ); ?>"><?php echo esc_html( tropa__( 'Новости' ) ); ?></a></li><?php endif; ?>
					<li><a href="<?php echo esc_url( tropa_contacts_url() ); ?>"><?php echo esc_html( tropa__( 'Контакты' ) ); ?></a></li>
				</ul>
			</div>
			<div>
				<h2 class="site-footer__title"><?php echo esc_html( tropa__( 'Связаться' ) ); ?></h2>
				<ul>
					<?php if ( $phone ) : ?><li><a href="<?php echo esc_attr( tropa_phone_href( $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></li><?php endif; ?>
					<?php if ( $email ) : ?><li><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></li><?php endif; ?>
					<?php foreach ( tropa_messengers() as $m ) : ?>
						<li><a href="<?php echo esc_url( $m[2] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $m[1] ); ?></a></li>
					<?php endforeach; ?>
					<?php if ( tropa_theme_opt( 'vk' ) ) : ?><li><a href="<?php echo esc_url( tropa_theme_opt( 'vk' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( tropa__( 'ВКонтакте' ) ); ?></a></li><?php endif; ?>
				</ul>
			</div>
		</div>
		<div class="footer-bottom">
			<span>© <?php echo esc_html( wp_date( 'Y' ) . ' «' . $brand['name'] . '»' ); ?><?php echo $legal ? '. ' . esc_html( implode( ', ', $legal ) ) : ''; ?></span>
			<span>
				<?php
				$links = array();
				foreach ( $docs as $key => $label ) {
					$url = function_exists( 'tropa_page_url' ) ? tropa_page_url( $key ) : '';
					if ( $url ) {
						$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
					}
				}
				$links[] = '<a href="#" data-cookie-settings>' . esc_html( tropa__( 'Настройки cookie' ) ) . '</a>';
				echo implode( ' · ', $links ); // phpcs:ignore WordPress.Security.EscapeOutput -- части экранированы выше.
				?>
			</span>
		</div>
	</div>
</footer>

<?php $messengers = tropa_messengers(); ?>
<?php if ( $messengers ) : ?>
<div class="msg-fab" role="group" aria-label="<?php echo esc_attr( tropa__( 'Написать в мессенджер' ) ); ?>">
	<?php foreach ( $messengers as $m ) : ?>
		<a class="<?php echo esc_attr( $m[0] ); ?>" href="<?php echo esc_url( $m[2] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( tropa__f( 'Написать в %s', $m[1] ) ); ?>"><?php echo tropa_icon( 'mx' === $m[0] ? 'max' : $m[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
	<?php endforeach; ?>
</div>
<?php endif; ?>

<div class="sticky-cta">
	<?php if ( $phone ) : ?><a class="btn" href="<?php echo esc_attr( tropa_phone_href( $phone ) ); ?>"><?php echo esc_html( tropa__( 'Позвонить' ) ); ?></a><?php endif; ?>
	<a class="btn btn--accent" href="<?php echo esc_url( tropa_schedule_url() ); ?>"><?php echo esc_html( tropa__( 'Выбрать тур' ) ); ?></a>
</div>

<?php wp_footer(); ?>
</body>
</html>
