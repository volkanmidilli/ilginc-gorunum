<?php
// Yeni yazı sayfası (Aşama 2). Canlıya alınana kadar yalnız önizlemeyi açan yönetici, yalnız iki deneme yazısında görür.

defined( 'ABSPATH' ) || exit;

const IG_YAZI_DENEME = array( 'wright-kardesler-ucagi-nasil-icat-etti', 'cirt-cirt-nasil-icat-edildi' );

function ig_yazi_canli() {
	return ig_canli() && 'canli' === get_option( 'ig_yazi' );
}

// Bu istekte yeni yazı sayfası mı gösterilecek? Ana sorgu kurulduktan sonra çağrılır.
function ig_yazi() {
	if ( is_admin() || ! did_action( 'wp' ) || ! is_singular( 'post' ) || post_password_required() ) {
		return false;
	}
	return ig_yazi_canli() || ( ig_canli() && current_user_can( 'manage_options' ) && get_user_meta( get_current_user_id(), 'ig_yazi_onizleme', true )
		&& in_array( get_queried_object()->post_name, IG_YAZI_DENEME, true ) );
}

/* ---------- Yazı başına bilgiler: düzenleyicideki "İcat bilgileri" kutusundan değişir ---------- */

function ig_alanlar() {
	return array(
		'icat_yili'      => array( 'İcat yılı', 'Örnek: 1903', 'absint' ),
		'kisa_ad'        => array( 'Kısa ad', 'Örnek: Uçak', 'sanitize_text_field' ),
		'video_turu'     => array( 'Video türü', 'uzun, short ya da yok', 'sanitize_key' ),
		'video_suresi'   => array( 'Video süresi', 'Yalnız uzun videoda. Örnek: 8:24', 'sanitize_text_field' ),
		'video_kapagi'   => array( 'Video kapağı', 'Medya kitaplığındaki görselin numarası', 'absint' ),
		'acelen_varsa'   => array( 'Acelen varsa', 'Yazının ilk paragrafından, en çok 40 kelime', 'sanitize_textarea_field' ),
		'temel_bilgiler' => array( 'Temel bilgiler', 'En çok üç satır. Her satır "Ad: bilgi" biçiminde', 'sanitize_textarea_field' ),
	);
}

add_action( 'init', function () {
	foreach ( ig_alanlar() as $ad => $a ) {
		register_post_meta( 'post', $ad, array(
			'type'              => 'absint' === $a[2] ? 'integer' : 'string',
			'description'       => $a[0],
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => $a[2],
			'auth_callback'     => function ( $izin, $anahtar, $id ) {
				return current_user_can( 'edit_post', $id );
			},
		) );
	}
} );

add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'ig-icat', 'İcat bilgileri', function ( $yazi ) {
		wp_nonce_field( 'ig_icat', 'ig_icat_nonce' );
		foreach ( ig_alanlar() as $ad => $a ) {
			$deger = get_post_meta( $yazi->ID, $ad, true );
			printf( '<p><label for="ig-%1$s"><strong>%2$s</strong></label><br>', esc_attr( $ad ), esc_html( $a[0] ) );
			if ( 'sanitize_textarea_field' === $a[2] ) {
				printf( '<textarea id="ig-%1$s" name="ig_icat[%1$s]" rows="3" class="widefat">%2$s</textarea>', esc_attr( $ad ), esc_textarea( $deger ) );
			} else {
				printf( '<input type="text" id="ig-%1$s" name="ig_icat[%1$s]" value="%2$s" class="widefat">', esc_attr( $ad ), esc_attr( $deger ? $deger : '' ) );
			}
			echo '<span class="description">' . esc_html( $a[1] ) . '</span></p>';
		}
	}, 'post', 'normal' );
} );

add_action( 'save_post_post', function ( $id ) {
	if ( ! isset( $_POST['ig_icat'], $_POST['ig_icat_nonce'] ) || ! is_array( $_POST['ig_icat'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ig_icat_nonce'] ), 'ig_icat' )
		|| wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( ig_alanlar() as $ad => $a ) {
		if ( ! isset( $_POST['ig_icat'][ $ad ] ) || ! is_string( $_POST['ig_icat'][ $ad ] ) ) {
			continue;
		}
		$deger = call_user_func( $a[2], wp_unslash( $_POST['ig_icat'][ $ad ] ) );
		$deger ? update_post_meta( $id, $ad, wp_slash( $deger ) ) : delete_post_meta( $id, $ad );
	}
} );

// Bir kez çalışır: 16 yazının bilgileri ve video kapakları yerleşir. Dolu alana dokunmaz.
function ig_yazi_kur() {
	if ( get_option( 'ig_yazi_kurulum' ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tek_boy = function () {
		return array();
	};
	add_filter( 'intermediate_image_sizes_advanced', $tek_boy ); // Kapaklar zaten sayfadaki boyunda; 15 dosya hızla yüklensin.
	foreach ( json_decode( file_get_contents( __DIR__ . '/yazilar.json' ), true ) as $bilgi ) {
		$yazi = get_page_by_path( $bilgi['slug'], OBJECT, 'post' );
		if ( ! $yazi ) {
			continue;
		}
		foreach ( array_intersect_key( $bilgi, ig_alanlar() ) as $ad => $deger ) {
			if ( $deger && ! get_post_meta( $yazi->ID, $ad, true ) ) {
				update_post_meta( $yazi->ID, $ad, wp_slash( $deger ) );
			}
		}
		$kapak = __DIR__ . '/kapak/' . $bilgi['slug'] . '.jpg';
		if ( file_exists( $kapak ) && ! get_post_meta( $yazi->ID, 'video_kapagi', true ) ) {
			$dosya = wp_upload_bits( 'video-kapagi-' . $bilgi['slug'] . '.jpg', null, file_get_contents( $kapak ) );
			if ( empty( $dosya['error'] ) ) {
				$id = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'Video kapağı: ' . $yazi->post_title, 'post_status' => 'inherit' ), $dosya['file'], $yazi->ID );
				wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dosya['file'] ) );
				update_post_meta( $yazi->ID, 'video_kapagi', $id );
			}
		}
	}
	remove_filter( 'intermediate_image_sizes_advanced', $tek_boy );
	update_option( 'ig_yazi_kurulum', IG_SURUM, false );
}

/* ---------- Yazının parçaları ---------- */

// Yazının içeriğini ayırır: video gömmesi ve içindekiler gövdeden çıkar, kaynaklar numaralanır. Veritabanındaki yazı değişmez.
function ig_yazi_parcala( $html ) {
	$p = array( 'video' => '', 'icindekiler' => '', 'kaynak' => 0 );
	if ( preg_match( '~<figure[^>]*wp-block-embed-youtube.*?</figure>|(?:<div[^>]*>\s*|<p>\s*)?<iframe[^>]+youtube(?:-nocookie)?\.com/embed/.*?</iframe>(?:\s*</div>|\s*</p>)?~is', $html, $m )
		&& preg_match( '~(?:embed/|watch\?v=|shorts/|youtu\.be/)([\w-]{11})~', $m[0], $v ) ) {
		$p['video'] = $v[1];
		$html       = ig_ilkini_degistir( $m[0], '', $html );
	}
	// Rank Math bloğu; Pong yazısında aynı liste düz başlık ve listeyle yazılmış.
	if ( preg_match( '~<div[^>]*wp-block-rank-math-toc-block.*?</nav>\s*</div>~is', $html, $m ) ) {
		$p['icindekiler'] = preg_replace( '~<h2[^>]*>.*?</h2>~is', '', $m[0], 1 );
		$html             = ig_ilkini_degistir( $m[0], '', $html );
	} elseif ( preg_match( '~<h2[^>]*>\s*İçindekiler\s*</h2>\s*(<ul>.*?</ul>)\s*(?=<(?:h2|p|figure|div|!--))~isu', $html, $m ) ) {
		$p['icindekiler'] = '<nav>' . $m[1] . '</nav>';
		$html             = ig_ilkini_degistir( $m[0], '', $html );
	}
	// Kaynaklar: #kaynaklar başlığından sonraki ilk liste.
	if ( preg_match( '~^(.*<h2[^>]*id="kaynaklar".*?</h2>.*?)<(ul|ol)([^>]*)>(.*?)</\2>(.*)$~is', $html, $m ) ) {
		$adres  = array();
		$metin  = array();
		$no     = 0;
		$m[4]   = preg_replace_callback( '~<li([^>]*)>(.*?)</li>~is', function ( $l ) use ( &$no, &$adres, &$metin ) {
			$no++;
			if ( preg_match( '~href="([^"]+)"~', $l[2], $h ) ) {
				$adres[ html_entity_decode( $h[1] ) ] = $no;
				$metin[ $no ]                         = trim( wp_strip_all_tags( $l[2] ) );
			}
			return '<li' . $l[1] . ' id="kaynak-' . $no . '">' . $l[2] . '</li>';
		}, $m[4] );
		$p['kaynak'] = $no;
		// Cümledeki bağlantı kaynak listesindeki adresin aynısıysa kaynağı bellidir; değilse not konmaz.
		$gorulen = array();
		$m[1]    = preg_replace_callback( '~(<a [^>]*href="([^"]+)"[^>]*>.*?</a>)([.,;:!?)”"]*)~isu', function ( $b ) use ( $adres, $metin, &$gorulen ) {
			$n = $adres[ html_entity_decode( $b[2] ) ] ?? 0;
			if ( ! $n ) {
				return $b[0];
			}
			$not = '';
			if ( empty( $gorulen[ $n ] ) ) {
				$gorulen[ $n ] = true;
				$not           = '<span class="ig-not" aria-hidden="true"><b>' . $n . '</b> <a tabindex="-1" target="_blank" rel="noopener" href="' . $b[2] . '">' . $metin[ $n ] . '</a></span>';
			}
			return $b[0] . '<a class="ig-no" href="#kaynak-' . $n . '" aria-label="Kaynak ' . $n . '">' . $n . '</a>' . $not;
		}, $m[1] );
		$html = $m[1] . '<ol class="ig-kaynaklar">' . $m[4] . '</ol>' . $m[5];
	}
	$p['govde'] = $html;
	return $p;
}

function ig_ilkini_degistir( $ara, $koy, $metin ) {
	$i = strpos( $metin, $ara );
	return false === $i ? $metin : substr_replace( $metin, $koy, $i, strlen( $ara ) );
}

// Uçuş çubukları yalnız Wright yazısındadır: yazıdaki dört uçuşluk listeyi aynı sayılarla çizer.
add_filter( 'ig_yazi_govde', function ( $html, $yazi ) {
	if ( 'wright-kardesler-ucagi-nasil-icat-etti' !== $yazi->post_name || ! preg_match_all( '~<ol>.*?</ol>~is', $html, $listeler ) ) {
		return $html;
	}
	foreach ( $listeler[0] as $liste ) {
		if ( 4 !== preg_match_all( '~<li><strong>(\w+):</strong>\D*(\d+) saniye, (\d+) fit~u', $liste, $u, PREG_SET_ORDER ) ) {
			continue;
		}
		$enuzun = max( array_column( $u, 3 ) );
		$yeni   = '';
		foreach ( $u as $i => $k ) {
			$yeni .= sprintf( '<li><span>%d. %s</span><i style="--n:%s">%d m, %d saniye</i></li>', $i + 1, $k[1], round( $k[3] / $enuzun, 3 ), round( $k[3] * 0.3048 ), $k[2] );
		}
		// 120 fit 36,6 metredir; yazıda 36 m geçiyor, çubuk da yazıyla aynı sayıyı söyler.
		return ig_ilkini_degistir( $liste, '<ol class="ig-ucus">' . str_replace( '37 m,', '36 m,', $yeni ) . '</ol><p class="ig-kunye">Çubuklar mesafeyle orantılı, mesafe ve süreler yaklaşık. İlk uçuş bir Boeing 737-800’ün boyundan (39,5 m) kısa.</p>', $html );
	}
	return $html;
}, 10, 2 );

// Kapak ve oynat düğmesi. YouTube'a ancak oynatınca gidilir; izin Complianz'a yazılır. Bağlantı her durumda çalışır.
function ig_video( $yazi, $video ) {
	$kapak = (int) get_post_meta( $yazi->ID, 'video_kapagi', true );
	$dikey = 'short' === get_post_meta( $yazi->ID, 'video_turu', true );
	$sure  = get_post_meta( $yazi->ID, 'video_suresi', true );
	$gorsel = wp_get_attachment_image( $kapak ? $kapak : get_post_thumbnail_id( $yazi ), 'full', false, array( 'alt' => 'Video kapağı: ' . $yazi->post_title, 'loading' => 'eager', 'fetchpriority' => 'high' ) );
	return sprintf(
		'<div class="ig-video%s%s" data-video="%s"><div class="ig-ekran">%s<button type="button" class="ig-oynat" aria-label="Videoyu oynat"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5v15l12-7.5z"/></svg></button></div><div class="ig-video-alt"><span>Oynatınca YouTube çerez bırakır. Yenmiyor.</span><a href="%s" target="_blank" rel="noopener">YouTube’da aç%s</a></div></div>',
		$dikey ? ' ig-dikey' : '',
		$dikey && ! $kapak ? ' ig-kapaksiz' : '',
		esc_attr( $video ),
		$gorsel,
		esc_url( 'https://www.youtube.com/' . ( $dikey ? 'shorts/' : 'watch?v=' ) . $video ),
		$sure ? ', ' . esc_html( $sure ) : ''
	);
}

function ig_acelen_varsa( $yazi ) {
	$metin = trim( (string) get_post_meta( $yazi->ID, 'acelen_varsa', true ) );
	if ( '' === $metin ) {
		return '';
	}
	$bilgi = '';
	foreach ( array_slice( preg_split( '/\R/u', (string) get_post_meta( $yazi->ID, 'temel_bilgiler', true ), -1, PREG_SPLIT_NO_EMPTY ), 0, 3 ) as $satir ) {
		$iki = array_map( 'trim', explode( ':', $satir, 2 ) );
		if ( 2 === count( $iki ) && '' !== $iki[1] ) {
			$bilgi .= '<div><dt>' . esc_html( $iki[0] ) . '</dt><dd>' . esc_html( $iki[1] ) . '</dd></div>';
		}
	}
	return '<section class="ig-kisa' . ( $bilgi ? '' : ' ig-tek' ) . '" aria-labelledby="ig-acelen"><div><h2 id="ig-acelen">Acelen varsa</h2><p>' . esc_html( $metin ) . '</p></div>' . ( $bilgi ? "<dl>$bilgi</dl>" : '' ) . '</section>';
}

// İcat yılına göre önceki ve sonraki yazı. Aynı yılda yeni yazı önce gelir.
function ig_zaman_komsulari( $yazi ) {
	$sira = get_posts( array( 'numberposts' => -1, 'post_status' => 'publish', 'meta_key' => 'icat_yili', 'orderby' => array( 'meta_value_num' => 'ASC', 'ID' => 'DESC' ), 'meta_type' => 'UNSIGNED', 'no_found_rows' => true, 'update_post_term_cache' => false ) );
	$yer  = array_search( $yazi->ID, wp_list_pluck( $sira, 'ID' ), true );
	return false === $yer ? array() : array_filter( array( 'Önceki' => $sira[ $yer - 1 ] ?? null, 'Sonraki' => $sira[ $yer + 1 ] ?? null ) );
}

/* ---------- Gösterim ---------- */

add_filter( 'single_template', function ( $dosya ) {
	return ig_yazi() ? __DIR__ . '/yazi-sablon.php' : $dosya;
} );
add_action( 'template_redirect', function () {
	if ( ! ig_yazi_canli() && ig_yazi() ) {
		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
		do_action( 'litespeed_control_set_nocache', 'yazi sayfasi onizlemesi' );
		nocache_headers();
	}
}, 0 );

// Yönetici çubuğundaki "Yeni tasarım" menüsünün yazı sayfası satırları; işlemler yeni.php'deki ig_tasarim'dan gelir.
function ig_yazi_islem( $is ) {
	if ( 'yazi-ac' === $is ) {
		ig_yazi_kur();
		update_user_meta( get_current_user_id(), 'ig_yazi_onizleme', 1 );
		return get_permalink( get_page_by_path( IG_YAZI_DENEME[0], OBJECT, 'post' ) );
	}
	if ( 'yazi-kapat' === $is ) {
		delete_user_meta( get_current_user_id(), 'ig_yazi_onizleme' );
	} elseif ( 'yazi-canli' === $is && ig_canli() && get_option( 'ig_yazi_kurulum' ) ) {
		update_option( 'ig_yazi', 'canli' );
		ig_onbellek_temizle();
	} elseif ( 'yazi-geri' === $is ) {
		delete_option( 'ig_yazi' );
		ig_onbellek_temizle();
	}
	return '';
}
