<?php
/**
 * Plugin Name: İlginç İcatlar Görünümü
 * Description: Kadence temasının üstüne manşetli ana sayfa, konu resimleri, alt bölüm ve açık/koyu tema düğmesi ekler. Kapatınca eski görünüm döner.
 * Version: 1.2.0
 * Requires PHP: 7.4
 * Update URI: https://github.com/volkanmidilli/ilginc-gorunum
 */

defined( 'ABSPATH' ) || exit;

const IG_SURUM = '1.2.0';

// Açıp kapatınca eski sayfalar önbellekten gelmesin.
function ig_onbellek_temizle() {
	do_action( 'litespeed_purge_all' );
}
register_activation_hook( __FILE__, 'ig_onbellek_temizle' );
register_deactivation_hook( __FILE__, 'ig_onbellek_temizle' );

// Yeni sürümü GitHub'dan öğrenir; WordPress "şimdi güncelle" düğmesini kendisi gösterir.
// Dışarıdan yalnız sürüm numarası okunur, zip'in adresi burada sabittir.
const IG_DEPO = 'https://github.com/volkanmidilli/ilginc-gorunum';
add_filter( 'update_plugins_github.com', function ( $guncelleme, $veri, $dosya ) {
	if ( plugin_basename( __FILE__ ) !== $dosya ) {
		return $guncelleme;
	}
	$yanit = wp_remote_get( IG_DEPO . '/releases/latest/download/surum.json', array( 'timeout' => 8 ) );
	if ( 200 !== wp_remote_retrieve_response_code( $yanit ) ) {
		return $guncelleme;
	}
	$bilgi = json_decode( wp_remote_retrieve_body( $yanit ), true );
	$surum = is_array( $bilgi ) && is_string( $bilgi['version'] ?? null ) ? $bilgi['version'] : '';
	if ( ! preg_match( '/^\d+\.\d+\.\d+$/D', $surum ) ) {
		return $guncelleme;
	}
	return array(
		'slug'    => 'ilginc-gorunum',
		'version' => $surum,
		'url'     => IG_DEPO,
		'package' => IG_DEPO . "/releases/download/v$surum/ilginc-gorunum.zip",
	);
}, 10, 3 );
add_action( 'upgrader_process_complete', function ( $yukleyici, $bilgi ) {
	if ( 'plugin' === ( $bilgi['type'] ?? '' ) && in_array( plugin_basename( __FILE__ ), (array) ( $bilgi['plugins'] ?? $bilgi['plugin'] ?? array() ), true ) ) {
		ig_onbellek_temizle();
	}
}, 10, 2 );

// Varsayılan koyu; ziyaretçi başka seçtiyse sayfa çizilmeden değişir.
add_filter( 'language_attributes', function ( $cikti ) {
	return is_admin() ? $cikti : $cikti . ' data-tema="koyu"';
} );
add_action( 'wp_head', function () {
	echo '<script data-no-optimize="1" data-no-defer="1">try{if(localStorage.getItem("ig-tema")==="acik")document.documentElement.dataset.tema="acik"}catch(e){}</script>' . "\n";
}, 0 );

// Stil ve betik sayfanın içine yazılır: hosting ayrı dosyalara ara ara 503 verdiği için görünüm onlara bağlı kalmasın.
add_action( 'wp_enqueue_scripts', function () {
	$css = str_replace( 'logo-koyu.png', esc_url_raw( plugins_url( 'logo-koyu.png', __FILE__ ) ), file_get_contents( __DIR__ . '/stil.css' ) );
	wp_register_style( 'ilginc-gorunum', false, array(), IG_SURUM );
	wp_enqueue_style( 'ilginc-gorunum' );
	wp_add_inline_style( 'ilginc-gorunum', $css );
	wp_register_script( 'ilginc-gorunum', false, array(), IG_SURUM, true );
	wp_enqueue_script( 'ilginc-gorunum' );
	wp_add_inline_script( 'ilginc-gorunum', file_get_contents( __DIR__ . '/tema.js' ) );
}, 100 );

// Karta "videolu" ve okuma süresi bilgisini sınıf olarak ekler; tema.js bunları yazıya çevirir.
add_filter( 'post_class', function ( $siniflar, $ek, $id ) {
	if ( is_admin() || 'post' !== get_post_type( $id ) ) {
		return $siniflar;
	}
	$icerik  = (string) get_post_field( 'post_content', $id );
	$kelime  = count( preg_split( '/\s+/u', wp_strip_all_tags( strip_shortcodes( $icerik ) ), -1, PREG_SPLIT_NO_EMPTY ) ?: array() );
	$siniflar[] = 'ig-dk-' . max( 1, (int) round( $kelime / 200 ) );
	if ( preg_match( '/youtu\.?be/i', $icerik ) ) {
		$siniflar[] = 'ig-videolu';
	}
	return $siniflar;
}, 10, 3 );

// Ana sayfada üç manşetten sonra konu resimleri.
add_action( 'the_post', function ( $yazi, $sorgu = null ) {
	if ( ! $sorgu || ! $sorgu->is_main_query() || ! $sorgu->is_home() || $sorgu->is_paged() || $sorgu->is_feed()
		|| 3 !== $sorgu->current_post || ! did_action( 'wp_body_open' ) ) {
		return;
	}
	$konular = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 8 ) );
	$html    = '';
	foreach ( $konular as $konu ) {
		$son = get_posts( array( 'category' => $konu->term_id, 'numberposts' => 1, 'meta_key' => '_thumbnail_id', 'fields' => 'ids' ) );
		if ( $son ) {
			$html .= sprintf(
				'<a href="%s"><i>%s</i>%s</a>',
				esc_url( get_category_link( $konu ) ),
				get_the_post_thumbnail( $son[0], 'thumbnail', array( 'alt' => '' ) ),
				esc_html( $konu->name )
			);
		}
	}
	echo '<li class="ig-konular"><nav aria-label="Konular">' . $html . '</nav></li><li class="ig-baslik"><h2>Diğer yazılar</h2></li>'; // phpcs:ignore
}, 10, 2 );

// Alt bölüm: Kadence'in tek satırlık alt bilgisinin yerine geçer.
// Sayfa bağlantıları kısa adla bulunur; yayında olmayan sayfa hiç görünmez.
function ig_alt_bolum() {
	$konular = '';
	foreach ( get_categories( array( 'orderby' => 'name' ) ) as $konu ) {
		$konular .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( get_category_link( $konu ) ), esc_html( $konu->name ) );
	}
	$sayfalar = '';
	foreach ( array( 'hakkimizda' => 'Hakkımızda', 'iletisim' => 'Bize Ulaşın', 'gizlilik-politikasi' => 'Gizlilik Politikası' ) as $yol => $ad ) {
		$sayfa = get_page_by_path( $yol );
		if ( $sayfa && 'publish' === $sayfa->post_status ) {
			$sayfalar .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $sayfa ) ), esc_html( $ad ) );
		}
	}
	?>
	<footer id="colophon" class="site-footer ig-alt" role="contentinfo">
		<div class="site-container">
			<div class="ig-alt-ust">
				<div class="ig-alt-marka">
					<?php echo has_custom_logo() ? get_custom_logo() : '<strong>' . esc_html( get_bloginfo( 'name' ) ) . '</strong>'; // phpcs:ignore ?>
					<p>Her gün kullandığımız eşyaların nasıl ortaya çıktığını, kaynaklarıyla anlatıyoruz.</p>
					<div class="ig-alt-sosyal">
						<a href="https://www.youtube.com/@ilgincicatlar" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M22.5 7.2a2.8 2.8 0 0 0-2-2C18.8 4.7 12 4.7 12 4.7s-6.8 0-8.5.5a2.8 2.8 0 0 0-2 2A29 29 0 0 0 1 12a29 29 0 0 0 .5 4.8 2.8 2.8 0 0 0 2 2c1.7.5 8.5.5 8.5.5s6.8 0 8.5-.5a2.8 2.8 0 0 0 2-2A29 29 0 0 0 23 12a29 29 0 0 0-.5-4.8zM9.8 15.3V8.7l5.7 3.3z"/></svg>YouTube</a>
						<a href="https://www.instagram.com/ilgincicatlarcom/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r=".6" fill="currentColor"/></svg>Instagram</a>
					</div>
				</div>
				<?php if ( $konular ) : ?>
				<nav class="ig-alt-konular" aria-labelledby="ig-alt-k"><h2 id="ig-alt-k">Konular</h2><ul><?php echo $konular; // phpcs:ignore ?></ul></nav>
				<?php endif; ?>
				<?php if ( $sayfalar ) : ?>
				<nav aria-labelledby="ig-alt-s"><h2 id="ig-alt-s">İlginç İcatlar</h2><ul><?php echo $sayfalar; // phpcs:ignore ?></ul></nav>
				<?php endif; ?>
			</div>
			<p class="ig-alt-son">© <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
		</div>
	</footer>
	<?php
}
add_action( 'wp', function () {
	if ( remove_action( 'kadence_footer', 'Kadence\\footer_markup' ) ) {
		add_action( 'kadence_footer', 'ig_alt_bolum' );
	}
} );
