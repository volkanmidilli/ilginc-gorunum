<?php
// Yeni tasarımın 404 sayfası. Metin ve düğme "404 sayfası (yeni tasarım)" bileşen alanından gelir.

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="ig-yok">
	<div class="ig-yok-ic">
		<div class="ig-yok-metin"><?php dynamic_sidebar( 'ig-404' ); ?></div>
		<div class="ig-yok-kisi"><span class="ig-balon ig-yan" aria-live="polite">Dün buradaydı sanki.</span><?php echo ig_kisi( 'sanki', true ); // phpcs:ignore ?></div>
	</div>
</div>
<?php
get_footer();
