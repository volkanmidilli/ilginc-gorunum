<?php
// Yeni tasarım (2027). Ziyaretçi eskisini görmeye devam eder; önizlemeyi yalnız onu açan yönetici görür.
// "Canlıya al" Kadence ayarlarını yazar ve eskileri saklar, "Eski tasarıma dön" onları geri koyar.

defined( 'ABSPATH' ) || exit;

function ig_canli() {
	return 'canli' === get_option( 'ig_tasarim' );
}

// Yönetici bu sayfada yeni tasarımın önizlemesine mi bakıyor?
function ig_onizleme() {
	return ! ig_canli() && ! is_admin() && ! wp_doing_ajax() && ! is_customize_preview() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		&& did_action( 'init' ) && current_user_can( 'manage_options' )
		&& get_user_meta( get_current_user_id(), 'ig_onizleme', true ) && get_option( 'ig_yeni_kurulum' );
}

function ig_yeni() {
	return ig_canli() || ig_onizleme();
}

/* ---------- Kadence ayarları: önizlemede süzgeçle, canlıda gerçekten yazılarak ---------- */

const IG_PALET = array( '#FF2E63', '#08D9D6', '#EAEAEA', '#EAEAEA', '#B3BBC8', '#B3BBC8', '#313846', '#1C2029', '#252A34' );

function ig_yeni_ayarlar() {
	$k    = (array) get_option( 'ig_yeni_kurulum', array() );
	$olcu = function ( $masaustu, $mobil ) {
		return array( 'size' => array( 'mobile' => $mobil, 'tablet' => $masaustu, 'desktop' => $masaustu ), 'unit' => array( 'mobile' => 'px', 'tablet' => 'px', 'desktop' => 'px' ) );
	};
	$bos  = array( 'top' => array(), 'main' => array(), 'bottom' => array() );
	$renk = array( 'color' => '#14171D', 'hover' => '#14171D' );
	return array(
		'base_font'                     => array( 'size' => array( 'desktop' => 16 ), 'lineHeight' => array( 'desktop' => 1.5 ), 'family' => '"Hanken Grotesk", system-ui', 'google' => false, 'weight' => '400', 'variant' => 'regular', 'color' => 'palette4' ),
		'heading_font'                  => array( 'family' => '"Bricolage Grotesque", "Arial Black"', 'google' => false ),
		'buttons_color'                 => $renk,
		'buttons_background'            => array( 'color' => 'palette1', 'hover' => 'palette1' ),
		'header_desktop_items'          => array( 'main' => array( 'main_left' => array( 'logo', 'navigation' ), 'main_left_center' => array(), 'main_center' => array(), 'main_right_center' => array(), 'main_right' => array( 'search', 'button' ) ) ) + $bos,
		'header_mobile_items'           => array(
			'popup' => array( 'popup_content' => array( 'mobile-navigation' ) ),
			'main'  => array( 'main_left' => array( 'mobile-logo' ), 'main_center' => array(), 'main_right' => array( 'search', 'mobile-button', 'popup-toggle' ) ),
		) + $bos,
		'header_main_height'            => $olcu( 84, 68 ),
		'header_search_label'           => 'Evdeki bir şeyi yaz',
		'header_search_label_visiblity' => array( 'desktop' => true, 'tablet' => true, 'mobile' => true ),
		'header_button_label'           => 'Abone ol',
		'header_button_link'            => IG_ABONE,
		'header_button_target'          => true,
		'mobile_button_label'           => 'Abone ol',
		'mobile_button_link'            => IG_ABONE,
		'mobile_button_target'          => true,
		'nav_menu_locations'            => array( 'primary' => $k['ust'] ?? 0, 'mobile' => $k['ust'] ?? 0, 'ig-telefon' => $k['telefon'] ?? 0 ),
		'footer_items'                  => array(
			'top'    => array( 'top_1' => array( 'footer-widget4' ), 'top_2' => array(), 'top_3' => array(), 'top_4' => array(), 'top_5' => array() ),
			'middle' => array( 'middle_1' => array( 'footer-widget5' ), 'middle_2' => array( 'footer-widget2' ), 'middle_3' => array( 'footer-widget6' ), 'middle_4' => array(), 'middle_5' => array() ),
			'bottom' => array( 'bottom_1' => array( 'footer-html' ), 'bottom_2' => array(), 'bottom_3' => array(), 'bottom_4' => array(), 'bottom_5' => array() ),
		),
		'footer_top_columns'            => '1',
		'footer_middle_columns'         => '3',
	);
}

const IG_ABONE = 'https://www.youtube.com/@ilgincicatlar?sub_confirmation=1';

// Kadence paleti dokuz renkten fazlasını da tutar; yalnız ilk dokuzu değişir.
function ig_palet( $eski ) {
	$veri = json_decode( (string) $eski, true );
	$veri = is_array( $veri ) ? $veri : array();
	foreach ( IG_PALET as $i => $renk ) {
		$veri['palette'][ $i ] = array_merge( array( 'slug' => 'palette' . ( $i + 1 ), 'name' => 'Palette Color ' . ( $i + 1 ) ), $veri['palette'][ $i ] ?? array(), array( 'color' => $renk ) );
	}
	$veri['active'] = 'palette';
	foreach ( array( 'second-palette', 'third-palette' ) as $ek ) {
		$veri[ $ek ] = $veri[ $ek ] ?? $veri['palette'];
	}
	return wp_json_encode( $veri );
}

foreach ( array( 'option_', 'default_option_' ) as $ig_on ) {
	add_filter( $ig_on . 'kadence_global_palette', function ( $deger ) {
		return ig_onizleme() ? ig_palet( $deger ) : $deger;
	}, 5 );
}
add_action( 'init', function () {
	foreach ( array_keys( ig_yeni_ayarlar() ) as $ad ) {
		add_filter( "theme_mod_$ad", function ( $deger ) use ( $ad ) {
			return ig_onizleme() ? ig_yeni_ayarlar()[ $ad ] : $deger;
		} );
	}
}, 99 );

/* ---------- Önizleme, canlıya alma, geri dönüş ---------- */

add_action( 'after_setup_theme', function () {
	register_nav_menus( array( 'ig-telefon' => 'Telefon alt menüsü' ) );
}, 20 );
add_action( 'widgets_init', function () {
	register_sidebar( array( 'id' => 'ig-404', 'name' => '404 sayfası (yeni tasarım)', 'before_widget' => '<div id="%1$s" class="%2$s">', 'after_widget' => '</div>' ) );
}, 20 );

function ig_canliya_al() {
	if ( ig_canli() ) {
		return;
	}
	$yeni  = ig_yeni_ayarlar();
	$mods  = (array) get_theme_mods();
	$eski  = array( 'mods' => array(), 'palet' => get_option( 'kadence_global_palette', null ), 'simge' => get_option( 'site_icon' ) );
	foreach ( $yeni as $ad => $deger ) {
		$eski['mods'][ $ad ] = array_key_exists( $ad, $mods ) ? array( $mods[ $ad ] ) : array();
	}
	update_option( 'ig_eski_ayarlar', $eski, false );
	foreach ( $yeni as $ad => $deger ) {
		set_theme_mod( $ad, 'nav_menu_locations' === $ad ? $deger + (array) ( $mods[ $ad ] ?? array() ) : $deger );
	}
	update_option( 'kadence_global_palette', ig_palet( $eski['palet'] ) );
	$simge = ig_simge_yukle();
	if ( $simge ) {
		update_option( 'site_icon', $simge );
	}
	update_option( 'ig_tasarim', 'canli' );
	ig_onbellek_temizle();
}

function ig_geri_don() {
	$eski = get_option( 'ig_eski_ayarlar' );
	if ( ! ig_canli() || ! is_array( $eski ) ) {
		return;
	}
	foreach ( $eski['mods'] as $ad => $deger ) {
		$deger ? set_theme_mod( $ad, $deger[0] ) : remove_theme_mod( $ad );
	}
	null === $eski['palet'] ? delete_option( 'kadence_global_palette' ) : update_option( 'kadence_global_palette', $eski['palet'] );
	update_option( 'site_icon', $eski['simge'] );
	delete_option( 'ig_tasarim' );
	ig_onbellek_temizle();
}
register_deactivation_hook( dirname( __DIR__ ) . '/ilginc-gorunum.php', 'ig_geri_don' );

// Site simgesi medya kitaplığına bir kez yüklenir.
function ig_simge_yukle() {
	$k = (array) get_option( 'ig_yeni_kurulum', array() );
	if ( ! empty( $k['simge'] ) && get_post( $k['simge'] ) ) {
		return $k['simge'];
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$dosya = wp_upload_bits( 'ilginc-icatlar-simge-2027.png', null, file_get_contents( __DIR__ . '/site-simgesi.png' ) );
	if ( ! empty( $dosya['error'] ) ) {
		return 0;
	}
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Site simgesi', 'post_status' => 'inherit' ), $dosya['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dosya['file'] ) );
	$k['simge'] = $id;
	update_option( 'ig_yeni_kurulum', $k );
	return $id;
}

add_action( 'admin_post_ig_tasarim', function () {
	check_admin_referer( 'ig_tasarim' );
	if ( ! current_user_can( 'manage_options' ) || 'kadence' !== get_template() ) {
		wp_die( 'Bu işlem için yetkin yok.', 403 );
	}
	$is  = sanitize_key( $_GET['is'] ?? '' );
	$git = ig_yazi_islem( $is );
	if ( 'ac' === $is ) {
		if ( ! get_option( 'ig_yeni_kurulum' ) ) {
			require_once __DIR__ . '/kurulum.php';
			ig_yeni_kur();
		}
		update_user_meta( get_current_user_id(), 'ig_onizleme', 1 );
	} elseif ( 'kapat' === $is ) {
		delete_user_meta( get_current_user_id(), 'ig_onizleme' );
	} elseif ( 'canli' === $is && get_option( 'ig_yeni_kurulum' ) ) {
		ig_canliya_al();
	} elseif ( 'geri' === $is ) {
		ig_geri_don();
	}
	wp_safe_redirect( $git ? $git : home_url( '/' ) );
	exit;
} );

add_action( 'admin_bar_menu', function ( $cubuk ) {
	if ( ! current_user_can( 'manage_options' ) || 'kadence' !== get_template() ) {
		return;
	}
	$ekle = function ( $id, $ad, $is, $soru = '' ) use ( $cubuk ) {
		$cubuk->add_node( array(
			'id'     => "ig-$id",
			'parent' => 'ig-tasarim',
			'title'  => $ad,
			'href'   => wp_nonce_url( admin_url( "admin-post.php?action=ig_tasarim&is=$is" ), 'ig_tasarim' ),
			'meta'   => $soru ? array( 'onclick' => 'return confirm(' . wp_json_encode( $soru, JSON_UNESCAPED_UNICODE ) . ')' ) : array(),
		) );
	};
	$acik = get_user_meta( get_current_user_id(), 'ig_onizleme', true );
	$cubuk->add_node( array( 'id' => 'ig-tasarim', 'title' => 'Yeni tasarım: ' . ( ig_canli() ? 'canlıda' : ( $acik ? 'yalnız sen görüyorsun' : 'kapalı' ) ) ) );
	if ( ig_canli() ) {
		$yazi = get_user_meta( get_current_user_id(), 'ig_yazi_onizleme', true );
		if ( ig_yazi_canli() ) {
			$ekle( 'yazi-geri', 'Yazı sayfasını eski hâline döndür', 'yazi-geri', 'Yazı sayfası bütün ziyaretçiler için önceki görünüme dönsün mü?' );
		} elseif ( $yazi ) {
			$ekle( 'yazi-kapat', 'Yazı sayfası önizlemesini kapat', 'yazi-kapat' );
			$ekle( 'yazi-canli', 'Yazı sayfasını canlıya al', 'yazi-canli', 'Yeni yazı sayfasını bütün ziyaretçiler görsün mü?' );
		} else {
			$ekle( 'yazi-ac', 'Yazı sayfası önizlemesini aç (yalnız sen görürsün)', 'yazi-ac' );
		}
		$ekle( 'geri', 'Eski tasarıma dön', 'geri', 'Site bütün ziyaretçiler için eski tasarıma dönsün mü?' );
	} elseif ( $acik ) {
		$ekle( 'kapat', 'Önizlemeyi kapat', 'kapat' );
		$ekle( 'canli', 'Canlıya al', 'canli', 'Yeni tasarımı bütün ziyaretçiler görsün mü?' );
	} else {
		$ekle( 'ac', 'Önizlemeyi aç (yalnız sen görürsün)', 'ac' );
	}
}, 90 );

// Önizleme hiçbir önbelleğe girmesin.
add_action( 'template_redirect', function () {
	if ( ig_onizleme() ) {
		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
		do_action( 'litespeed_control_set_nocache', 'yeni tasarim onizlemesi' );
		nocache_headers();
	}
}, 0 );

/* ---------- Görünüm ---------- */

function ig_ikon( $ad ) {
	$yol = array(
		'ara'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'ev'     => '<path d="M4 11 12 4l8 7v9H4z"/>',
		'oynat'  => '<path d="M7 4.5v15l13-7.5z"/>',
		'zaman'  => '<path d="M3 12h18M7 8v8M12 5v14M17 9v6"/>',
	);
	return '<svg class="ig-s" viewBox="0 0 24 24" aria-hidden="true">' . $yol[ $ad ] . '</svg>';
}

// Sanki ve Meğer. 404'te Sanki tek renktir.
function ig_kisi( $kim, $tek_renk = false ) {
	$g = $tek_renk ? '#14171D' : 'var(--ig-metin)';
	$k = $tek_renk ? '#14171D' : ( 'sanki' === $kim ? 'var(--ig-pembe)' : 'var(--ig-turkuaz)' );
	$y = $tek_renk ? '#FFFFFF' : '#14171D';
	$goz = function ( $x, $r, $b ) {
		return "<circle cx=\"$x\" cy=\"44\" r=\"$r\" fill=\"#FFFFFF\"/><g class=\"ig-bebek\"><circle cx=\"$x\" cy=\"44\" r=\"$b\" fill=\"#14171D\"/></g>";
	};
	if ( 'sanki' === $kim ) {
		$kol = "<path d=\"M30 128Q4 122-4 92\" fill=\"none\" stroke=\"$g\" stroke-width=\"13\" stroke-linecap=\"round\"/>";
		$yuz = $goz( 45, 10.5, 5 ) . $goz( 75, 10.5, 5 ) . "<path d=\"M35 27q9-8 18-2M68 25q9-6 18 2\" fill=\"none\" stroke=\"$y\" stroke-width=\"4\" stroke-linecap=\"round\"/><path d=\"M47 62h26a13 13 0 0 1-26 0z\" fill=\"$y\"/>";
	} else {
		$kol = "<path d=\"M30 130Q8 138 8 160\" fill=\"none\" stroke=\"$g\" stroke-width=\"13\" stroke-linecap=\"round\"/><g transform=\"rotate(-10 6 172)\"><rect x=\"-20\" y=\"146\" width=\"46\" height=\"58\" rx=\"3\" fill=\"#FFFFFF\" stroke=\"#14171D\" stroke-width=\"3\"/><path d=\"M-11 161h28M-11 172h28M-11 183h18\" stroke=\"#14171D\" stroke-width=\"3.5\"/></g>";
		$yuz = $goz( 43, 12, 5.8 ) . $goz( 77, 12, 5.8 ) . '<g fill="none" stroke="#14171D" stroke-width="4"><circle cx="43" cy="44" r="14"/><circle cx="77" cy="44" r="14"/><path d="M57 42q3-3 6 0"/></g><path d="M50 69l20-4" stroke="#14171D" stroke-width="4.5" stroke-linecap="round"/>';
	}
	return '<button type="button" class="ig-kisi" data-kim="' . $kim . '" aria-label="' . ( 'sanki' === $kim ? 'Sanki' : 'Meğer' ) . ' bir şey söylesin"><svg viewBox="0 0 120 250" aria-hidden="true"><rect class="ig-govde" x="26" y="98" width="68" height="152" rx="8" fill="' . $g . '"/>' . $kol . '<g class="ig-kafa"><circle cx="60" cy="48" r="44" fill="' . $k . '"/>' . $yuz . '</g></svg></button>';
}

// Alt bölümdeki ikili; bileşenlerdeki [ig_ikili] kısa kodu silinirse görünmez.
add_shortcode( 'ig_ikili', function () {
	return ig_yeni() ? '<div class="ig-ikili"><div><span class="ig-balon" aria-live="polite">Ama dayım anlattı.</span>' . ig_kisi( 'sanki' ) . '</div><div><span class="ig-balon" aria-live="polite">Dayının kaynağı kim?</span>' . ig_kisi( 'meger' ) . '</div></div>' : '';
} );

// Logo tek kez tanımlanır, rengi temayla değişir.
add_action( 'wp_body_open', function () {
	if ( ig_yeni() ) {
		echo file_get_contents( __DIR__ . '/logo.svg' ); // phpcs:ignore
	}
} );
foreach ( array( 'kadence_custom_logo', 'get_custom_logo' ) as $ig_ad ) {
	add_filter( $ig_ad, function ( $html ) {
		return ig_yeni() ? preg_replace( '/<img[^>]*>/', '<svg class="ig-logo" viewBox="0 -1 463.1 79" role="img" aria-label="' . esc_attr( get_bloginfo( 'name' ) ) . '"><use href="#ig-logo"/></svg>', $html ) : $html;
	} );
}
add_filter( 'get_site_icon_url', function ( $adres ) {
	return ig_onizleme() ? plugins_url( 'site-simgesi.png', __FILE__ ) : $adres;
} );

// Tema düğmesi "Abone ol"un hemen solunda, sayfayla birlikte gelir.
foreach ( array( 'kadence_header_button', 'kadence_mobile_button' ) as $ig_ad ) {
	add_action( $ig_ad, function () {
		if ( ig_yeni() ) {
			echo '<button type="button" class="ig-tema" aria-label="Temayı değiştir"></button>';
		}
	}, 1 );
}

// Telefon alt menüsü: simge, menü öğesinin CSS sınıfından gelir (ig-s-ev, ig-s-oynat, ig-s-zaman, ig-s-ara).
add_action( 'wp_footer', function () {
	if ( ig_yeni() && has_nav_menu( 'ig-telefon' ) ) {
		wp_nav_menu( array( 'theme_location' => 'ig-telefon', 'container' => 'nav', 'container_class' => 'ig-altmenu', 'container_aria_label' => 'Alt menü', 'menu_class' => '', 'menu_id' => 'ig-altmenu', 'depth' => 1, 'fallback_cb' => false ) );
	}
}, 5 );
add_filter( 'nav_menu_item_title', function ( $ad, $oge, $ayar ) {
	if ( 'ig-telefon' === ( $ayar->theme_location ?? '' ) && preg_match( '/\big-s-(ev|oynat|zaman|ara)\b/', implode( ' ', (array) $oge->classes ), $m ) ) {
		return ig_ikon( $m[1] ) . $ad;
	}
	return $ad;
}, 10, 3 );

// Alt bölümde konular çok yazılıdan aza sıralanır.
add_filter( 'widget_categories_args', function ( $ayar ) {
	return ig_yeni() ? array( 'orderby' => 'count', 'order' => 'DESC' ) + $ayar : $ayar;
} );

add_filter( '404_template', function ( $dosya ) {
	return ig_yeni() && is_active_sidebar( 'ig-404' ) ? __DIR__ . '/404.php' : $dosya;
} );

// Yazı tipleri yükleme klasöründen gelir: barındırmanın bot koruması eklenti klasöründeki dosyalara bazen 503 veriyor.
function ig_font_adresi() {
	$y = wp_upload_dir( null, false );
	return file_exists( $y['basedir'] . '/ilginc-gorunum-font/hanken-grotesk-latin-wght-normal.woff2' ) ? set_url_scheme( $y['baseurl'] . '/ilginc-gorunum-font/' ) : plugins_url( 'font/', __FILE__ );
}

function ig_yeni_css() {
	return str_replace( 'url(font/', 'url(' . esc_url_raw( ig_font_adresi() ), file_get_contents( __DIR__ . '/yeni.css' ) );
}

// Ana sayfanın tek H1'i: görünmez, arama motoru ve ekran okuyucu için.
add_action( 'kadence_before_main_content', function () {
	if ( ig_yeni() && is_home() ) {
		echo '<h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>';
	}
} );

// 404 sayfasının tarayıcı başlığı, sayfadaki başlıktan gelir.
function ig_404_basligi( $baslik ) {
	if ( ! is_404() || ! ig_yeni() || ! is_active_sidebar( 'ig-404' ) ) {
		return $baslik;
	}
	ob_start();
	dynamic_sidebar( 'ig-404' );
	return preg_match( '~<h1[^>]*>(.*?)</h1>~is', ob_get_clean(), $m ) ? rtrim( trim( wp_strip_all_tags( $m[1] ) ), '.' ) . ' - ' . get_bloginfo( 'name' ) : $baslik;
}
add_filter( 'pre_get_document_title', 'ig_404_basligi', 99 );
add_filter( 'rank_math/frontend/title', 'ig_404_basligi', 99 );
