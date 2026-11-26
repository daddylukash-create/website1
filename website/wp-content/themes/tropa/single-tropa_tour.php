<?php
defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$tid     = get_the_ID();
	$m       = function ( $k ) use ( $tid ) {
		return get_post_meta( $tid, $k, true );
	};
	$lines   = function_exists( 'tropa_lines' ) ? 'tropa_lines' : fn( $t ) => array_filter( array_map( 'trim', explode( "\n", (string) $t ) ) );
	$pairs   = function_exists( 'tropa_pairs' ) ? 'tropa_pairs' : fn( $t ) => array();
	$regions = get_the_terms( $tid, 'tropa_region' );
	$region  = $regions && ! is_wp_error( $regions ) ? $regions[0] : null;
	$deps    = tropa_tour_departures( $tid );
	$guides  = tropa_tour_guides( $tid );
	$diff    = (int) $m( 'tropa_difficulty' );
	$labels  = function_exists( 'tropa_difficulty_labels' ) ? tropa_difficulty_labels() : array();
	$prepay  = (int) $m( 'tropa_prepay_percent' );
	$prepay  = $prepay ? $prepay : (int) tropa_theme_opt( 'prepay_percent', 30 );
	$program = call_user_func( $pairs, $m( 'tropa_program' ) );
	$incl    = (string) $m( 'tropa_included' );
	$excl    = (string) $m( 'tropa_excluded' );
	$addons  = (string) $m( 'tropa_addons' );
	$gear    = call_user_func( $lines, $m( 'tropa_gear' ) );
	$faq     = call_user_func( $pairs, $m( 'tropa_faq' ) );
	?>
<main id="main">
	<section class="hero hero--page">
		<div class="hero__media"><img src="<?php echo esc_url( tropa_tour_image_url( $tid, 'tropa-hero' ) ); ?>" alt="" fetchpriority="high"></div>
		<div class="container hero__content">
			<nav class="breadcrumbs" aria-label="<?php echo esc_attr( tropa__( 'Навигация' ) ); ?>">
				<a href="<?php echo esc_url( tropa_lang_url( home_url( '/' ) ) ); ?>"><?php echo esc_html( tropa__( 'Главная' ) ); ?></a> /
				<a href="<?php echo esc_url( get_post_type_archive_link( 'tropa_tour' ) ); ?>"><?php echo esc_html( tropa__( 'Туры' ) ); ?></a>
				<?php if ( $region ) : ?> / <a href="<?php echo esc_url( get_term_link( $region ) ); ?>"><?php echo esc_html( $region->name ); ?></a><?php endif; ?>
			</nav>
			<h1><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?><p class="hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
		</div>
	</section>

	<div class="container">
		<dl class="facts">
			<?php if ( $m( 'tropa_days' ) ) : ?><div><dt><?php echo esc_html( tropa__( 'Длительность' ) ); ?></dt><dd><?php echo esc_html( $m( 'tropa_days' ) . ' ' . tropa_theme_plural( (int) $m( 'tropa_days' ), 'день', 'дня', 'дней' ) ); ?></dd></div><?php endif; ?>
			<?php if ( $m( 'tropa_distance' ) ) : ?><div><dt><?php echo esc_html( tropa__( 'Маршрут' ) ); ?></dt><dd><?php echo esc_html( $m( 'tropa_distance' ) ); ?></dd></div><?php endif; ?>
			<?php if ( $m( 'tropa_elevation' ) ) : ?><div><dt><?php echo esc_html( tropa__( 'Рельеф / высота' ) ); ?></dt><dd><?php echo esc_html( $m( 'tropa_elevation' ) ); ?></dd></div><?php endif; ?>
			<?php if ( $diff && isset( $labels[ $diff ] ) ) : ?><div><dt><?php echo esc_html( tropa__( 'Сложность' ) ); ?></dt><dd><?php echo esc_html( $labels[ $diff ] . ' · ' . tropa__f( '%d из 5', $diff ) ); ?></dd></div><?php endif; ?>
			<?php if ( $m( 'tropa_group_size' ) ) : ?><div><dt><?php echo esc_html( tropa__( 'Группа' ) ); ?></dt><dd><?php echo esc_html( $m( 'tropa_group_size' ) ); ?></dd></div><?php endif; ?>
			<?php if ( $m( 'tropa_price_from' ) ) : ?><div><dt><?php echo esc_html( tropa__( 'Стоимость' ) ); ?></dt><dd><?php echo esc_html( tropa__( 'от' ) ); ?> <?php echo esc_html( tropa_money( $m( 'tropa_price_from' ) ) ); ?></dd></div><?php endif; ?>
		</dl>
	</div>

	<section class="section" style="padding-top:48px">
		<div class="container tour-layout">
			<div class="content">
				<h2><?php echo esc_html( tropa__( 'О туре' ) ); ?></h2>
				<?php the_content(); ?>

				<?php if ( $m( 'tropa_requirements' ) ) : ?>
					<h2><?php echo esc_html( tropa__( 'Кому подойдёт' ) ); ?></h2>
					<p><?php echo esc_html( $m( 'tropa_requirements' ) ); ?></p>
				<?php endif; ?>

				<?php if ( $m( 'tropa_plan_b' ) ) : ?>
					<div class="plan-b-box">
						<div class="plan-b-box__head">
							<span class="eyebrow"><?php echo esc_html( tropa__( 'Обход — не крюк' ) ); ?></span>
							<h3><?php echo esc_html( tropa__( 'Запасной маршрут и план Б по погоде' ) ); ?></h3>
						</div>
						<p><?php echo esc_html( $m( 'tropa_plan_b' ) ); ?></p>
					</div>
				<?php endif; ?>

				<?php if ( $program ) : ?>
					<h2><?php echo esc_html( tropa__( 'Программа по дням' ) ); ?></h2>
					<div class="program">
						<?php foreach ( $program as $i => $day ) : ?>
							<details<?php echo 0 === $i ? ' open' : ''; ?>>
								<summary><span class="program__day"><?php echo esc_html( tropa__f( 'День %d', (int) $i + 1 ) ); ?></span><?php echo esc_html( $day[0] ); ?></summary>
								<?php if ( $day[1] ) : ?><p class="program__text"><?php echo esc_html( $day[1] ); ?></p><?php endif; ?>
							</details>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( $incl || $excl || $addons ) : ?>
					<h2><?php echo esc_html( tropa__( 'Что входит в стоимость' ) ); ?></h2>
					<div class="incl">
						<?php if ( $incl ) : ?>
							<div class="box"><h3><?php echo esc_html( tropa__( 'Включено' ) ); ?></h3><?php tropa_theme_service_list( $incl, 'check-list' ); ?></div>
						<?php endif; ?>
						<?php if ( $excl ) : ?>
							<div class="box"><h3><?php echo esc_html( tropa__( 'Не включено' ) ); ?></h3><?php tropa_theme_service_list( $excl, 'cross-list' ); ?></div>
						<?php endif; ?>
						<?php if ( $addons ) : ?>
							<div class="box"><h3><?php echo esc_html( tropa__( 'Можно добавить' ) ); ?></h3><?php tropa_theme_service_list( $addons, 'plus-list', true ); ?></div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( $gear ) : ?>
					<div class="gear-checklist" data-gear-checklist="tour-<?php echo (int) $tid; ?>">
						<div class="gear-checklist__head">
							<h2><?php echo esc_html( tropa__( 'Что взять с собой' ) ); ?></h2>
							<div class="gear-checklist__actions">
								<span class="gear-checklist__progress" data-gear-progress></span>
								<button type="button" class="btn btn--sm" data-gear-print><?php echo esc_html( tropa__( 'Распечатать памятку' ) ); ?></button>
								<button type="button" class="btn btn--sm" data-gear-reset><?php echo esc_html( tropa__( 'Сбросить' ) ); ?></button>
							</div>
						</div>
						<p class="muted" style="margin-top:-4px;margin-bottom:16px"><?php echo esc_html( tropa__( 'Отмечайте собранные вещи — ваш список автоматически сохраняется на этом устройстве.' ) ); ?></p>
						<ul class="gear-checklist__list">
							<?php foreach ( $gear as $gi => $li ) : ?>
								<li>
									<label class="gear-checklist__item">
										<input type="checkbox" data-gear-idx="<?php echo (int) $gi; ?>">
										<span><?php echo esc_html( $li ); ?></span>
									</label>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<h2><?php echo esc_html( tropa__( 'Бронирование и оплата' ) ); ?></h2>
				<ul>
					<li><?php echo esc_html( tropa__f( 'Предоплата — %d%% от стоимости.', (int) $prepay ) ); ?></li>
					<?php if ( function_exists( 'tropa_booking_hold_sentence' ) ) : ?><li><?php echo esc_html( tropa_booking_hold_sentence() ); ?></li><?php endif; ?>
					<?php if ( tropa_theme_opt( 'balance_days' ) ) : ?><li><?php echo esc_html( tropa__f( 'Остаток оплачивается не позднее чем за %s до начала тура.', tropa_theme_opt( 'balance_days' ) . ' ' . tropa_theme_plural( (int) tropa_theme_opt( 'balance_days' ), 'день', 'дня', 'дней' ) ) ); ?></li><?php endif; ?>
					<?php $offer = function_exists( 'tropa_page_url' ) ? tropa_page_url( 'offer_page' ) : ''; ?>
					<?php if ( $offer ) : ?><li><?php echo wp_kses_post( tropa__f( 'Условия отмены — в %s.', '<a href="' . esc_url( $offer ) . '">' . esc_html( tropa__( 'условиях бронирования' ) ) . '</a>' ) ); ?></li><?php endif; ?>
				</ul>

				<?php if ( $faq ) : ?>
					<h2><?php echo esc_html( tropa__( 'Частые вопросы' ) ); ?></h2>
					<div class="program">
						<?php foreach ( $faq as $q ) : ?>
							<details><summary><?php echo esc_html( $q[0] ); ?></summary><p class="program__text"><?php echo esc_html( $q[1] ); ?></p></details>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<aside class="tour-aside">
				<div class="box">
					<h3><?php echo esc_html( tropa__( 'Даты выездов' ) ); ?></h3>
					<?php if ( $deps ) : ?>
						<ul class="dates-list">
							<?php
							foreach ( $deps as $dep ) :
								$d = tropa_departure_data( $dep );
								?>
								<li class="<?php echo 'full' === $d['status'] ? 'is-full' : ''; ?>">
									<strong><?php echo esc_html( tropa_date_range( $d['start'], $d['end'] ) ); ?></strong>
									<?php if ( $d['price'] ) : ?><span class="price" style="font-size:17px"><?php echo esc_html( tropa_money( $d['price'] ) ); ?></span><?php endif; ?>
									<span class="seats seats--<?php echo esc_attr( $d['status'] ); ?>"><?php echo esc_html( $d['seats_label'] ); ?></span>
									<?php
									$unpaid = function_exists( 'tropa_booking_unpaid_sentence' ) ? tropa_booking_unpaid_sentence( $d['id'] ) : '';
									if ( $unpaid ) :
										?>
										<span class="muted dep__unpaid"><?php echo esc_html( $unpaid ); ?></span>
									<?php endif; ?>
									<?php if ( function_exists( 'tropa_departure_visitor_lines' ) ) : $facts = tropa_departure_visitor_lines( $d ); ?>
										<?php if ( $facts ) : ?><span class="muted"><?php echo esc_html( implode( ' · ', $facts ) ); ?></span><?php endif; ?>
									<?php endif; ?>
									<?php if ( $d['bookable'] ) : ?>
										<a class="btn btn--sm" href="#book" data-departure="<?php echo (int) $d['id']; ?>"><?php echo esc_html( 'full' === $d['status'] ? tropa__( 'В лист ожидания' ) : tropa__( 'Выбрать' ) ); ?></a>
									<?php endif; ?>
									<?php if ( $d['guides'] && count( $guides ) > 1 ) : ?>
										<span class="muted"><?php echo esc_html( tropa__( 'Гид:' ) ); ?> <?php echo esc_html( implode( ', ', array_map( 'get_the_title', $d['guides'] ) ) ); ?></span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p class="muted"><?php echo esc_html( tropa__( 'Даты скоро появятся. Оставьте заявку — сообщим первыми.' ) ); ?></p>
					<?php endif; ?>
				</div>

				<?php if ( $guides ) : ?>
					<div class="box">
						<h3><?php echo esc_html( count( $guides ) > 1 ? tropa__( 'Ведут тур' ) : tropa__( 'Ведёт тур' ) ); ?></h3>
						<?php
						foreach ( $guides as $g ) :
							$g_exp  = (string) get_post_meta( $g->ID, 'tropa_experience', true );
							$g_cert = (string) get_post_meta( $g->ID, 'tropa_certs', true );
							?>
							<a class="guide-mini" href="<?php echo esc_url( get_permalink( $g ) ); ?>">
								<?php tropa_guide_photo( $g, 'guide-mini__photo' ); ?>
								<span>
									<strong><?php echo esc_html( get_the_title( $g ) ); ?></strong>
									<small><?php echo esc_html( get_post_meta( $g->ID, 'tropa_role', true ) ); ?></small>
									<?php if ( $g_exp || $g_cert ) : ?>
										<small class="guide-mini__meta"><?php echo esc_html( implode( ' · ', array_filter( array( $g_exp, $g_cert ) ) ) ); ?></small>
									<?php endif; ?>
								</span>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="box" id="book">
					<h3><?php echo esc_html( tropa__( 'Забронировать' ) ); ?></h3>
					<?php echo shortcode_exists( 'tropa_request_form' ) ? do_shortcode( '[tropa_request_form tour="' . (int) $tid . '"]' ) : ''; // phpcs:ignore ?>
				</div>
			</aside>
		</div>
	</section>
</main>
	<?php
endwhile;
get_footer();
