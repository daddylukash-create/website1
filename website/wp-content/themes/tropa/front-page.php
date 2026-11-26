<?php
defined( 'ABSPATH' ) || exit;
get_header();

$hero_img = (int) tropa_home( 'hero_image' );
$hero_url = $hero_img ? wp_get_attachment_image_url( $hero_img, 'tropa-hero' ) : '';
$hero_url = $hero_url ? $hero_url : tropa_theme_illustration();
$video    = tropa_home( 'hero_video' );
$wizard   = tropa_wizard_url();
?>
<main id="main">
	<section class="hero">
		<div class="hero__media">
			<?php if ( $video ) : ?>
				<video src="<?php echo esc_url( $video ); ?>" poster="<?php echo esc_url( $hero_url ); ?>" autoplay muted loop playsinline preload="metadata"></video>
			<?php else : ?>
				<img src="<?php echo esc_url( $hero_url ); ?>" alt="" fetchpriority="high">
			<?php endif; ?>
		</div>
		<div class="container hero__content">
			<span class="eyebrow hero__eyebrow"><?php echo esc_html( tropa_home( 'hero_eyebrow' ) ); ?></span>
			<h1><?php echo esc_html( tropa_home( 'hero_title' ) ); ?> <em><?php echo esc_html( tropa_home( 'hero_accent' ) ); ?></em></h1>
			<p class="hero__lead"><?php echo esc_html( tropa_home( 'hero_lead' ) ); ?></p>
			<div class="hero__actions">
				<a class="btn btn--accent" href="<?php echo esc_url( tropa_schedule_url() ); ?>"><?php echo esc_html( tropa__( 'Смотреть расписание' ) ); ?></a>
				<?php if ( $wizard ) : ?>
					<a class="btn btn--ghost" href="<?php echo esc_url( $wizard ); ?>"><?php echo esc_html( tropa__( 'Собрать свой тур' ) ); ?></a>
				<?php else : ?>
					<a class="btn btn--ghost" href="#request"><?php echo esc_html( tropa__( 'Задать вопрос' ) ); ?></a>
				<?php endif; ?>
			</div>
			<div class="hero__stats">
				<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
					<?php if ( tropa_home( "stat{$i}_value" ) ) : ?>
						<div><strong><?php echo esc_html( tropa_home( "stat{$i}_value" ) ); ?></strong><span><?php echo esc_html( tropa_home( "stat{$i}_label" ) ); ?></span></div>
					<?php endif; ?>
				<?php endfor; ?>
			</div>
		</div>
	</section>

	<div class="topo-divider" aria-hidden="true">
		<svg viewBox="0 0 1200 48" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
			<path d="M0 34C180 12 320 42 520 22C720 2 880 38 1200 16" stroke="currentColor" stroke-width="1.5" stroke-dasharray="6 6" opacity="0.45"/>
			<path d="M0 20C240 44 440 8 680 28C900 46 1040 10 1200 28" stroke="currentColor" stroke-width="2"/>
		</svg>
	</div>

	<section class="section section--tight">
		<div class="container">
			<div class="self-check reveal" data-self-check>
				<div class="self-check__head">
					<div>
						<span class="eyebrow"><?php echo esc_html( tropa__( 'Первый шаг · Не по прямой' ) ); ?></span>
						<h2><?php echo esc_html( tropa__( 'Проверьте свой темп за 30 секунд' ) ); ?></h2>
					</div>
					<p class="muted"><?php echo esc_html( tropa__( 'Выберите утверждение, которое ближе всего к вашему опыту — мы подскажем подходящий уровень сложности и формат выезда.' ) ); ?></p>
				</div>
				<div class="self-check__options" role="radiogroup" aria-label="<?php echo esc_attr( tropa__( 'Ваш опыт' ) ); ?>">
					<button type="button" class="self-check__btn is-active" data-level="1" data-result="<?php echo esc_attr( tropa__( 'Уровень 1–2 из 5 · Походы выходного дня по Подмосковью (15–22 км налегке) и видовые треккинги Кавказа или КМВ без тяжёлого рюкзака.' ) ); ?>">
						<strong><?php echo esc_html( tropa__( 'Гуляю по паркам и лесу' ) ); ?></strong>
						<span><?php echo esc_html( tropa__( 'Хочу перезагрузиться на природе на 1–2 дня или попробовать первые горы налегке' ) ); ?></span>
					</button>
					<button type="button" class="self-check__btn" data-level="3" data-result="<?php echo esc_attr( tropa__( 'Уровень 2–3 из 5 · Многодневные треккинги по Кавказу, Дагестану, Алтаю, Байкалу и Камчатке (переходы по 12–18 км с дневным рюкзаком).' ) ); ?>">
						<strong><?php echo esc_html( tropa__( 'Спокойно прохожу 15 км с рюкзаком' ) ); ?></strong>
						<span><?php echo esc_html( tropa__( 'Готов к дневным переходам с набором высоты 600–900 м и ночёвкам в горах' ) ); ?></span>
					</button>
					<button type="button" class="self-check__btn" data-level="4" data-result="<?php echo esc_attr( tropa__( 'Уровень 4–5 из 5 · Высотные программы и восхождение на Эльбрус (5 642 м) с плавной ступенчатой акклиматизацией и двумя гидами.' ) ); ?>">
						<strong><?php echo esc_html( tropa__( 'Хожу в горы и тренирую выносливость' ) ); ?></strong>
						<span><?php echo esc_html( tropa__( 'Ищу технический маршрут, перевал или своё первое восхождение на пятитысячник' ) ); ?></span>
					</button>
				</div>
				<div class="self-check__output" aria-live="polite">
					<span class="self-check__badge"><?php echo esc_html( tropa__( 'Рекомендация клуба:' ) ); ?></span>
					<p data-self-check-text><?php echo esc_html( tropa__( 'Уровень 1–2 из 5 · Походы выходного дня по Подмосковью (15–22 км налегке) и видовые треккинги Кавказа или КМВ без тяжёлого рюкзака.' ) ); ?></p>
					<a class="btn btn--sm btn--accent" href="<?php echo esc_url( get_post_type_archive_link( 'tropa_tour' ) ); ?>"><?php echo esc_html( tropa__( 'Смотреть подходящие туры' ) ); ?> →</a>
				</div>
			</div>
		</div>
	</section>

	<?php if ( tropa_core_active() ) : ?>
		<?php $deps = tropa_query_departures( array( 'limit' => 5 ) ); ?>
		<?php if ( $deps ) : ?>
		<section class="section">
			<div class="container">
				<div class="section__head reveal">
					<div><span class="eyebrow"><?php echo esc_html( tropa__( 'Расписание' ) ); ?></span><h2><?php echo esc_html( tropa__( 'Ближайшие выезды' ) ); ?></h2></div>
					<a class="btn" href="<?php echo esc_url( tropa_schedule_url() ); ?>"><?php echo esc_html( tropa__( 'Всё расписание' ) ); ?> →</a>
				</div>
				<div class="schedule-list reveal"><?php echo tropa_render_schedule_list( $deps ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в функции. ?></div>
			</div>
		</section>
		<?php endif; ?>

		<?php $regions = get_terms( array( 'taxonomy' => 'tropa_region', 'parent' => 0, 'hide_empty' => false ) ); ?>
		<?php if ( $regions && ! is_wp_error( $regions ) ) : ?>
		<section class="section section--alt" id="directions">
			<div class="container">
				<div class="section__head reveal">
					<div><span class="eyebrow"><?php echo esc_html( tropa__( 'Куда едем' ) ); ?></span><h2><?php echo esc_html( tropa__( 'Направления' ) ); ?></h2></div>
					<p><?php echo esc_html( tropa__( 'От прогулки выходного дня в Подмосковье до восхождения на высшую точку Европы. Выберите регион, чтобы увидеть туры и даты.' ) ); ?></p>
				</div>
				<div class="grid grid--3">
					<?php foreach ( $regions as $i => $term ) : ?>
						<?php get_template_part( 'template-parts/region-card', null, array( 'term' => $term, 'wide' => 0 === $i ) ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php endif; ?>

		<?php
		$featured_tours = new WP_Query(
			array(
				'post_type'      => 'tropa_tour',
				'posts_per_page' => 9,
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			)
		);
		if ( $featured_tours->have_posts() ) :
			?>
		<section class="section" id="formats">
			<div class="container">
				<div class="section__head reveal">
					<div><span class="eyebrow"><?php echo esc_html( tropa__( 'От прогулки до восхождения' ) ); ?></span><h2><?php echo esc_html( tropa__( 'Маршруты по форматам' ) ); ?></h2></div>
					<div class="format-switcher" data-format-switcher role="tablist" aria-label="<?php echo esc_attr( tropa__( 'Формат маршрута' ) ); ?>">
						<button type="button" class="btn btn--sm btn--accent is-active" data-format-filter="all"><?php echo esc_html( tropa__( 'Все форматы' ) ); ?></button>
						<button type="button" class="btn btn--sm" data-format-filter="weekend"><?php echo esc_html( tropa__( 'На выходные (1–2 дня)' ) ); ?></button>
						<button type="button" class="btn btn--sm" data-format-filter="mountains"><?php echo esc_html( tropa__( 'Большие горы (5–10 дней)' ) ); ?></button>
						<button type="button" class="btn btn--sm" data-format-filter="summit"><?php echo esc_html( tropa__( 'Восхождения' ) ); ?></button>
					</div>
				</div>
				<div class="grid grid--3" data-format-grid>
					<?php
					while ( $featured_tours->have_posts() ) :
						$featured_tours->the_post();
						get_template_part( 'template-parts/tour-card' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
		<?php endif; ?>
	<?php endif; ?>

	<section class="section">
		<div class="container">
			<div class="section__head reveal"><div><span class="eyebrow"><?php echo esc_html( tropa__( 'Почему с нами' ) ); ?></span><h2><?php echo esc_html( tropa__( 'Приключение без лишнего риска' ) ); ?></h2></div></div>
			<div class="features">
				<?php foreach ( array( 1 => 'shield', 2 => 'group', 3 => 'wallet', 4 => 'home' ) as $i => $icon ) : ?>
					<?php if ( tropa_home( "feature{$i}_title" ) ) : ?>
					<div class="feature reveal">
						<div class="feature__icon"><?php echo tropa_icon( $icon ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
						<h3><?php echo esc_html( tropa_home( "feature{$i}_title" ) ); ?></h3>
						<p><?php echo esc_html( tropa_home( "feature{$i}_text" ) ); ?></p>
					</div>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<?php
	$guides = new WP_Query( array( 'post_type' => 'tropa_guide', 'posts_per_page' => 3, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) );
	if ( $guides->have_posts() ) :
		?>
	<section class="section section--alt">
		<div class="container">
			<div class="section__head reveal">
				<div><span class="eyebrow"><?php echo esc_html( tropa__( 'Команда' ) ); ?></span><h2><?php echo esc_html( tropa__( 'Те, кто поведёт вас' ) ); ?></h2></div>
				<a class="btn" href="<?php echo esc_url( get_post_type_archive_link( 'tropa_guide' ) ); ?>"><?php echo esc_html( tropa__( 'Вся команда' ) ); ?> →</a>
			</div>
			<div class="grid grid--3">
				<?php
				while ( $guides->have_posts() ) :
					$guides->the_post();
					get_template_part( 'template-parts/guide-card' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php
	$reviews = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) tropa_home( 'reviews' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( '' !== $parts[0] ) {
			$reviews[] = $parts;
		}
	}
	if ( $reviews ) :
		?>
	<section class="section">
		<div class="container">
			<div class="section__head reveal">
				<div><span class="eyebrow"><?php echo esc_html( tropa__( 'Отзывы' ) ); ?></span><h2><?php echo esc_html( tropa__( 'Что говорят участники' ) ); ?></h2></div>
				<?php if ( tropa_home( 'reviews_link' ) ) : ?><a class="btn" href="<?php echo esc_url( tropa_home( 'reviews_link' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( tropa__( 'Ещё отзывы' ) ); ?> →</a><?php endif; ?>
			</div>
			<div class="grid grid--3">
				<?php foreach ( $reviews as $rv ) : ?>
					<figure class="quote reveal">
						<blockquote><?php echo esc_html( $rv[0] ); ?></blockquote>
						<?php if ( ! empty( $rv[1] ) ) : ?><footer><?php echo esc_html( $rv[1] ); ?></footer><?php endif; ?>
					</figure>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php
	$news = new WP_Query( array( 'post_type' => 'post', 'posts_per_page' => 3, 'ignore_sticky_posts' => true ) );
	if ( $news->have_posts() ) :
		?>
	<section class="section section--alt" id="news">
		<div class="container">
			<div class="section__head reveal">
				<div><span class="eyebrow"><?php echo esc_html( tropa__( 'Новости' ) ); ?></span><h2><?php echo esc_html( tropa__( 'Из жизни клуба' ) ); ?></h2></div>
				<?php if ( tropa_news_url() ) : ?><a class="btn" href="<?php echo esc_url( tropa_news_url() ); ?>"><?php echo esc_html( tropa__( 'Все новости' ) ); ?> →</a><?php endif; ?>
			</div>
			<div class="grid grid--3">
				<?php
				while ( $news->have_posts() ) :
					$news->the_post();
					get_template_part( 'template-parts/post-card' );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
			<?php get_template_part( 'template-parts/tg-strip' ); ?>
		</div>
	</section>
		<?php
	endif;
	?>

	<section class="section">
		<div class="container">
			<div class="cta-band reveal">
				<img src="<?php echo esc_url( tropa_theme_illustration( 'altai' ) ); ?>" alt="" loading="lazy">
				<span class="eyebrow hero__eyebrow"><?php echo esc_html( tropa__( 'Частная группа или команда' ) ); ?></span>
				<h2><?php echo esc_html( tropa__( 'Свой маршрут, свои даты, своя компания' ) ); ?></h2>
				<p><?php echo esc_html( tropa__( 'Соберём выезд под вашу задачу: от однодневного корпоративного маршрута в Подмосковье до экспедиции на Кавказ или Камчатку. Для друзей, семьи и команд.' ) ); ?></p>
				<?php if ( $wizard ) : ?>
					<a class="btn btn--accent" href="<?php echo esc_url( $wizard ); ?>"><?php echo esc_html( tropa__( 'Собрать тур за 3 минуты' ) ); ?></a>
				<?php else : ?>
					<a class="btn btn--accent" href="#request"><?php echo esc_html( tropa__( 'Оставить заявку' ) ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<?php
	while ( is_page() && have_posts() ) :
		the_post();
		if ( get_the_content() ) :
			?>
			<section class="section"><div class="container content"><?php the_content(); ?></div></section>
			<?php
		endif;
	endwhile;
	?>

	<?php tropa_request_section(); ?>
</main>
<?php
get_footer();
