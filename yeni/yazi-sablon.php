<?php
// Yeni yazı sayfası şablonu. Bilgisi olmayan parça hiç görünmez.

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	$ig_yazi  = get_post();
	$ig_p     = ig_yazi_parcala( apply_filters( 'the_content', get_the_content() ) );
	$ig_konu  = get_the_category();
	$ig_sure  = preg_match( '/\big-dk-(\d+)/', implode( ' ', get_post_class() ), $ig_m ) ? $ig_m[1] : 0;
	$ig_dikey = $ig_p['video'] && 'short' === get_post_meta( $ig_yazi->ID, 'video_turu', true );
	$ig_komsu = ig_zaman_komsulari( $ig_yazi );
	?>
<main id="main" class="ig-yazi site-main">
	<article <?php post_class( 'ig-yazi-govde' ); ?>>
		<header class="ig-yazi-bas">
			<?php if ( $ig_konu ) : ?>
				<a class="ig-konu" href="<?php echo esc_url( get_category_link( $ig_konu[0] ) ); ?>"><?php echo esc_html( $ig_konu[0]->name ); ?></a>
			<?php endif; ?>
			<h1><?php the_title(); ?></h1>
			<p class="ig-kunye"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				<?php if ( $ig_sure ) : ?><span><?php echo (int) $ig_sure; ?> dk okuma</span><?php endif; ?>
				<?php if ( $ig_p['kaynak'] ) : ?><a href="#kaynaklar"><?php echo (int) $ig_p['kaynak']; ?> kaynak</a><?php endif; ?></p>
		</header>
		<div class="ig-yazi-ust<?php echo $ig_dikey ? ' ig-yan-yana' : ''; ?>">
			<?php
			echo ig_acelen_varsa( $ig_yazi ); // phpcs:ignore
			if ( $ig_p['video'] ) {
				echo ig_video( $ig_yazi, $ig_p['video'] ); // phpcs:ignore
			}
			if ( ! $ig_p['video'] || $ig_dikey ) {
				the_post_thumbnail( 'full', array( 'class' => 'ig-kapak', 'sizes' => '(max-width:1048px) 100vw, 1000px' ) );
			}
			?>
		</div>
		<div class="ig-sutunlar<?php echo $ig_p['icindekiler'] ? '' : ' ig-icsiz'; ?>">
			<?php if ( $ig_p['icindekiler'] ) : ?>
				<details class="ig-ic" open><summary>Bu yazıda</summary><?php echo $ig_p['icindekiler']; // phpcs:ignore ?></details>
				<script data-no-optimize="1" data-no-defer="1">if(innerWidth<768)document.querySelector('.ig-ic').open=false</script>
			<?php endif; ?>
			<div class="ig-metin entry-content single-content"><?php echo apply_filters( 'ig_yazi_govde', $ig_p['govde'], $ig_yazi ); // phpcs:ignore ?></div>
		</div>
	</article>
	<?php if ( $ig_komsu ) : ?>
		<section class="ig-devam" aria-labelledby="ig-devam">
			<h2 id="ig-devam">Çay bitmediyse</h2>
			<div>
				<?php foreach ( $ig_komsu as $ig_yon => $ig_y ) : ?>
					<a href="<?php echo esc_url( get_permalink( $ig_y ) ); ?>"><?php echo get_the_post_thumbnail( $ig_y, 'medium_large', array( 'alt' => '', 'sizes' => '240px' ) ); // phpcs:ignore ?>
						<span><b><?php echo (int) get_post_meta( $ig_y->ID, 'icat_yili', true ); ?></b><strong><?php echo esc_html( $ig_yon . ' icat: ' . get_the_title( $ig_y ) ); ?></strong></span></a>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
	<?php if ( comments_open() || get_comments_number() ) : ?>
		<details class="ig-yorum"<?php echo get_comments_number() ? ' open' : ''; ?>><summary>Yorum yaz</summary><?php comments_template(); ?></details>
	<?php endif; ?>
</main>
	<?php
endwhile;
get_footer();
