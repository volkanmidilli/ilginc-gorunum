<?php
/**
 * Plugin Name: İlginç İcatlar Görünümü
 * Description: Kadence temasının üstüne manşetli ana sayfa, konu resimleri, alt bölüm renkleri ve açık/koyu tema düğmesi ekler. Kapatınca eski görünüm döner.
 * Version: 1.5.0
 * Requires PHP: 7.4
 * Update URI: https://github.com/volkanmidilli/ilginc-gorunum
 */

defined( 'ABSPATH' ) || exit;

const IG_SURUM = '1.5.0';

require __DIR__ . '/yeni/yeni.php';
require __DIR__ . '/yeni/yazi.php';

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
	$css = ig_yeni() ? ig_yeni_css() : str_replace( 'logo-koyu.png', esc_url_raw( plugins_url( 'logo-koyu.png', __FILE__ ) ), file_get_contents( __DIR__ . '/stil.css' ) );
	$css = str_replace( '/*ICERIK*/', file_get_contents( __DIR__ . '/icerik.css' ), $css );
	$css .= ig_yazi() ? file_get_contents( __DIR__ . '/yeni/yazi.css' ) : '';
	wp_register_style( 'ilginc-gorunum', false, array(), IG_SURUM );
	wp_enqueue_style( 'ilginc-gorunum' );
	wp_add_inline_style( 'ilginc-gorunum', $css );
	wp_register_script( 'ilginc-gorunum', false, array(), IG_SURUM, true );
	wp_enqueue_script( 'ilginc-gorunum' );
	wp_add_inline_script( 'ilginc-gorunum', file_get_contents( __DIR__ . '/tema.js' ) . ( ig_yeni() ? file_get_contents( __DIR__ . '/yeni/yeni.js' ) : '' ) . ( ig_yazi() ? file_get_contents( __DIR__ . '/yeni/yazi.js' ) : '' ) );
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

// Alt bölümün menüsü ve bileşenleri bir kez yerleştirilir; sonra yalnız panelden yönetilir.
add_action( 'admin_init', function () {
	if ( get_option( 'ig_alt_kuruldu' ) || ! current_user_can( 'manage_options' ) || 'kadence' !== get_template() ) {
		return;
	}
	if ( add_option( 'ig_alt_kuruldu', IG_SURUM ) ) { // Aynı anda iki sayfa açılırsa yalnız biri kurar.
		require __DIR__ . '/alt-kurulum.php';
		ig_alt_kur();
		ig_onbellek_temizle();
	}
} );
