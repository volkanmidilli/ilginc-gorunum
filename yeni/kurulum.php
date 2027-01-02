<?php
// Yeni tasarımın menüleri ve bileşenleri bir kez kurulur; sonra yalnız panelden yönetilir.
// Eski tasarımın kullandığı hiçbir menüye ya da bileşene dokunmaz.

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/../alt-kurulum.php';

function ig_menu_kur( $ad, $ogeler ) {
	$menu = wp_create_nav_menu( $ad );
	if ( is_wp_error( $menu ) ) {
		$var = wp_get_nav_menu_object( $ad );
		return $var ? $var->term_id : 0;
	}
	foreach ( $ogeler as $oge ) {
		$alt = $oge['alt'] ?? array();
		unset( $oge['alt'] );
		$id = wp_update_nav_menu_item( $menu, 0, $oge + array( 'menu-item-status' => 'publish' ) );
		foreach ( $alt as $a ) {
			wp_update_nav_menu_item( $menu, 0, $a + array( 'menu-item-status' => 'publish', 'menu-item-parent-id' => $id ) );
		}
	}
	return $menu;
}

function ig_yeni_kur() {
	$adres = function ( $ad, $url, $sinif = '', $yeni_sekme = false ) {
		return array( 'menu-item-title' => $ad, 'menu-item-url' => $url, 'menu-item-classes' => $sinif, 'menu-item-target' => $yeni_sekme ? '_blank' : '' );
	};
	$sayfa = function ( $yol, $ad ) {
		$s = get_page_by_path( $yol );
		return $s && 'publish' === $s->post_status ? array( array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $s->ID, 'menu-item-title' => $ad ) ) : array();
	};
	$konular = array();
	foreach ( get_categories( array( 'orderby' => 'count', 'order' => 'DESC' ) ) as $k ) {
		$konular[] = array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'category', 'menu-item-object-id' => $k->term_id );
	}
	$kanal = 'https://www.youtube.com/@ilgincicatlar';

	$klasor = wp_upload_dir()['basedir'] . '/ilginc-gorunum-font';
	wp_mkdir_p( $klasor );
	foreach ( glob( __DIR__ . '/font/*' ) as $dosya ) {
		copy( $dosya, $klasor . '/' . basename( $dosya ) );
	}

	$k            = array();
	$k['ust']     = ig_menu_kur( 'Üst menü (yeni tasarım)', array_merge(
		array( $adres( 'Konular', '#' ) + array( 'alt' => $konular ), $adres( 'Videolar', $kanal, '', true ) ),
		$sayfa( 'hakkimizda', 'Hakkımızda' )
	) );
	$k['telefon'] = ig_menu_kur( 'Telefon alt menüsü', array(
		$adres( 'Ana sayfa', home_url( '/' ), 'ig-s-ev' ),
		$adres( 'Kısa video', "$kanal/shorts", 'ig-s-oynat', true ),
		$adres( 'Ara', home_url( '/?s=' ), 'ig-s-ara' ),
	) );
	$k['site']    = ig_menu_kur( 'Site (alt bölüm)', array_merge(
		$sayfa( 'hakkimizda', 'Hakkımızda' ),
		$sayfa( 'iletisim', 'Bize ulaşın' ),
		$sayfa( 'gizlilik-politikasi', 'Gizlilik politikası' ),
		$sayfa( 'cerez-politikasi-ab', 'Çerez politikası' )
	) );

	$blok   = function ( $icerik ) {
		return ig_bilesen_ekle( 'block', array( 'content' => $icerik ) );
	};
	$dugme  = function ( $ad, $url, $ikincil = false, $sekme = true ) {
		return '<!-- wp:button' . ( $ikincil ? ' {"className":"is-style-outline"}' : '' ) . ' --><div class="wp-block-button' . ( $ikincil ? ' is-style-outline' : '' ) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $url ) . '"' . ( $sekme ? ' target="_blank" rel="noopener"' : '' ) . ">$ad</a></div><!-- /wp:button -->";
	};
	$alanlar = wp_get_sidebars_widgets();
	$yeni    = array(
		'footer4' => array(
			$blok( '<!-- wp:paragraph {"className":"ig-soz"} --><p class="ig-soz">Bir hikâyenin çok anlatılması, doğru olduğu anlamına gelmez.</p><!-- /wp:paragraph --><!-- wp:buttons --><div class="wp-block-buttons">' . $dugme( 'YouTube’da abone ol', IG_ABONE ) . $dugme( 'Instagram’da takip et', 'https://www.instagram.com/ilgincicatlarcom/', true ) . '</div><!-- /wp:buttons -->' ),
			$blok( '<!-- wp:shortcode -->[ig_ikili]<!-- /wp:shortcode -->' ),
		),
		'footer5' => array(
			$blok( '<!-- wp:site-logo {"width":246} /-->' ),
			$blok( '<!-- wp:paragraph --><p>Patent kayıtlarından, müze arşivlerinden ve bilimsel çalışmalardan yararlanıyoruz. Kaynaklar her yazının içinde, espriler bizden.</p><!-- /wp:paragraph -->' ),
		),
		'footer6' => array( ig_bilesen_ekle( 'nav_menu', array( 'title' => 'Site', 'nav_menu' => $k['site'] ) ) ),
		'ig-404'  => array(
			$blok( '<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">Bu sayfa henüz icat edilmedi.</h1><!-- /wp:heading --><!-- wp:paragraph --><p>Patent ofisine de sorduk, başvuru yok. Aradığın şey başka bir adreste olabilir.</p><!-- /wp:paragraph --><!-- wp:buttons --><div class="wp-block-buttons">' . $dugme( 'Ana sayfaya dön', home_url( '/' ), false, false ) . '</div><!-- /wp:buttons -->' ),
		),
	);
	foreach ( $yeni as $alan => $bilesenler ) {
		// Alanda elle konmuş bir şey varsa silinmez, "Etkin olmayan bileşenler"e taşınır.
		$alanlar['wp_inactive_widgets'] = array_merge( $alanlar['wp_inactive_widgets'] ?? array(), $alanlar[ $alan ] ?? array() );
		$alanlar[ $alan ]               = $bilesenler;
	}
	wp_set_sidebars_widgets( $alanlar );
	update_option( 'ig_yeni_kurulum', $k );
}
