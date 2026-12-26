<?php
// Alt bölümün ilk kurulumu: WordPress menüsü, bileşenler ve Kadence alt bilgi düzeni.

defined( 'ABSPATH' ) || exit;

function ig_bilesen_ekle( $tur, $ayar ) {
	$hepsi   = get_option( "widget_$tur", array() );
	$hepsi   = is_array( $hepsi ) ? $hepsi : array();
	$no      = max( array_merge( array( 1 ), array_filter( array_keys( $hepsi ), 'is_int' ) ) ) + 1;
	$hepsi[ $no ]          = $ayar;
	$hepsi['_multiwidget'] = 1;
	update_option( "widget_$tur", $hepsi );
	return "$tur-$no";
}

function ig_alt_kur() {
	// Orta satırda bir şey varsa alt bölüm elle düzenlenmiş demektir; dokunma.
	$duzen = get_theme_mod( 'footer_items' );
	$duzen = is_array( $duzen ) ? $duzen : array();
	if ( array_filter( (array) ( $duzen['middle'] ?? array() ) ) ) {
		return;
	}

	$menu = wp_get_nav_menu_object( 'Alt Menü' );
	$menu = $menu ? $menu->term_id : wp_create_nav_menu( 'Alt Menü' );
	if ( is_wp_error( $menu ) ) {
		return;
	}
	if ( ! wp_get_nav_menu_items( $menu ) ) {
		foreach ( array( 'hakkimizda' => '', 'iletisim' => 'Bize Ulaşın', 'gizlilik-politikasi' => '' ) as $yol => $ad ) {
			$sayfa = get_page_by_path( $yol );
			if ( $sayfa && 'publish' === $sayfa->post_status ) {
				wp_update_nav_menu_item( $menu, 0, array(
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $sayfa->ID,
					'menu-item-title'     => $ad,
					'menu-item-status'    => 'publish',
				) );
			}
		}
	}

	$alanlar = wp_get_sidebars_widgets();
	$yeni    = array(
		'footer1' => array(
			ig_bilesen_ekle( 'block', array( 'content' => '<!-- wp:site-logo {"width":190} /-->' ) ),
			ig_bilesen_ekle( 'block', array( 'content' => "<!-- wp:paragraph -->\n<p>Her gün kullandığımız eşyaların nasıl ortaya çıktığını, kaynaklarıyla anlatıyoruz.</p>\n<!-- /wp:paragraph -->" ) ),
		),
		'footer2' => array( ig_bilesen_ekle( 'categories', array( 'title' => 'Konular', 'count' => 0, 'hierarchical' => 0, 'dropdown' => 0 ) ) ),
		'footer3' => array( ig_bilesen_ekle( 'nav_menu', array( 'title' => get_bloginfo( 'name' ), 'nav_menu' => $menu ) ) ),
	);
	foreach ( $yeni as $alan => $bilesenler ) {
		// Alanda duran eski bileşenler silinmez, "Etkin olmayan bileşenler"e taşınır.
		$alanlar['wp_inactive_widgets'] = array_merge( $alanlar['wp_inactive_widgets'] ?? array(), $alanlar[ $alan ] ?? array() );
		$alanlar[ $alan ]               = $bilesenler;
	}
	wp_set_sidebars_widgets( $alanlar );

	foreach ( array( 'youtube' => 'https://www.youtube.com/@ilgincicatlar', 'instagram' => 'https://www.instagram.com/ilgincicatlarcom/' ) as $ad => $adres ) {
		if ( ! get_theme_mod( $ad . '_link' ) ) {
			set_theme_mod( $ad . '_link', $adres );
		}
	}
	$sosyal = array();
	foreach ( array( 'youtube' => 'YouTube', 'instagram' => 'Instagram' ) as $ad => $etiket ) {
		$sosyal[] = array( 'id' => $ad, 'enabled' => true, 'source' => 'icon', 'url' => '', 'imageid' => '', 'width' => 24, 'icon' => $ad, 'label' => $etiket );
	}
	set_theme_mod( 'footer_social_items', array( 'items' => $sosyal ) );
	set_theme_mod( 'footer_social_show_label', true );
	set_theme_mod( 'footer_social_style', 'outline' );

	$duzen['middle'] = array(
		'middle_1' => array( 'footer-widget1', 'footer-social' ),
		'middle_2' => array( 'footer-widget2' ),
		'middle_3' => array( 'footer-widget3' ),
		'middle_4' => array(),
		'middle_5' => array(),
	);
	$duzen += array( 'top' => array( 'top_1' => array(), 'top_2' => array(), 'top_3' => array(), 'top_4' => array(), 'top_5' => array() ), 'bottom' => array( 'bottom_1' => array( 'footer-html' ), 'bottom_2' => array(), 'bottom_3' => array(), 'bottom_4' => array(), 'bottom_5' => array() ) );
	set_theme_mod( 'footer_items', $duzen );
	set_theme_mod( 'footer_middle_direction', array( 'mobile' => '', 'tablet' => '', 'desktop' => 'column' ) );
	if ( in_array( get_theme_mod( 'footer_html_content', '{copyright} {year} {site-title} {theme-credit}' ), array( '', '{copyright} {year} {site-title} {theme-credit}' ), true ) ) {
		set_theme_mod( 'footer_html_content', '{copyright} {year} {site-title}' );
	}
}
