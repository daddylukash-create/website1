<?php
/** Блок «Заявка и контакты». $args: title, lead, tour. */
defined( 'ABSPATH' ) || exit;
$title = $args['title'] ?? tropa__( 'Поехали вместе?' );
$lead  = $args['lead'] ?? tropa__( 'Выберите тур и дату — менеджер свяжется в течение рабочего дня, ответит на вопросы и поможет подготовиться.' );
$phone = tropa_theme_opt( 'phone' );
$email = tropa_theme_opt( 'email' );
?>
<section class="section section--alt" id="request">
	<div class="container contacts">
		<div class="reveal">
			<span class="eyebrow"><?php echo esc_html( tropa__( 'Заявка и контакты' ) ); ?></span>
			<h2><?php echo esc_html( $title ); ?></h2>
			<p class="lead"><?php echo esc_html( $lead ); ?></p>
			<ul class="contact-list">
				<?php if ( $phone ) : ?><li><small><?php echo esc_html( tropa__( 'Телефон' ) ); ?></small><a href="<?php echo esc_attr( tropa_phone_href( $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></li><?php endif; ?>
				<?php if ( $email ) : ?><li><small><?php echo esc_html( tropa__( 'Почта' ) ); ?></small><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></li><?php endif; ?>
				<?php $messengers = tropa_messengers(); ?>
				<?php if ( $messengers || tropa_theme_opt( 'vk' ) ) : ?>
					<li><small><?php echo esc_html( tropa__( 'Мессенджеры' ) ); ?></small>
						<div class="messengers">
							<?php foreach ( $messengers as $m ) : ?>
								<a class="btn btn--sm" href="<?php echo esc_url( $m[2] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $m[1] ); ?></a>
							<?php endforeach; ?>
							<?php if ( tropa_theme_opt( 'vk' ) ) : ?><a class="btn btn--sm" href="<?php echo esc_url( tropa_theme_opt( 'vk' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( tropa__( 'ВКонтакте' ) ); ?></a><?php endif; ?>
						</div>
					</li>
				<?php endif; ?>
				<?php if ( tropa_theme_opt( 'address' ) ) : ?><li><small><?php echo esc_html( tropa__( 'Офис' ) ); ?><?php echo tropa_theme_opt( 'work_hours' ) ? ' · ' . esc_html( tropa_theme_opt( 'work_hours' ) ) : ''; ?></small><span><?php echo esc_html( tropa_theme_opt( 'address' ) ); ?></span></li><?php endif; ?>
			</ul>
		</div>
		<div class="box reveal">
			<?php
			if ( shortcode_exists( 'tropa_request_form' ) ) {
				echo do_shortcode( '[tropa_request_form tour="' . (int) ( $args['tour'] ?? 0 ) . '"]' );
			} else {
				echo '<p>' . esc_html( tropa__( 'Включите плагин «Тропа — основа сайта», чтобы здесь появилась форма заявки.' ) ) . '</p>';
			}
			?>
		</div>
	</div>
</section>
