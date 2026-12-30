<?php
defined( 'ABSPATH' ) || exit;
$popular = array(
	'women-silver-ring'         => 'انگشتر',
	'women-silver-bracelet'     => 'دستبند',
	'women-silver-necklace'     => 'گردنبند',
	'women-silver-jewelry-sets' => 'نیم‌ست',
);
$menu = static function ( $location ) {
	wp_nav_menu( array( 'theme_location' => $location, 'depth' => 1, 'container' => false, 'menu_class' => 'ng-foot-links', 'fallback_cb' => false ) );
};
?>
<div class="ng-foot">
	<div class="ng-wide">
		<section>
			<h3>صفحات پربازدید</h3>
			<?php
			if ( has_nav_menu( 'ng-shop' ) ) {
				$menu( 'ng-shop' );
			} else {
				foreach ( $popular as $slug => $name ) {
					$term = get_term_by( 'slug', $slug, 'product_cat' ) ?: get_term_by( 'name', $name, 'product_cat' );
					$url  = $term ? get_term_link( $term ) : false;
					if ( ! $url || is_wp_error( $url ) ) {
						$url = add_query_arg( array( 's' => rawurlencode( $name ), 'post_type' => 'product' ), home_url( '/' ) );
					}
					echo '<a href="' . esc_url( $url ) . '">' . esc_html( $name . ' نقره زنانه' ) . '</a>';
				}
			}
			if ( has_nav_menu( 'ng-groups' ) ) {
				$menu( 'ng-groups' );
			}
			?>
		</section>
		<section>
			<h3>آخرین مقالات</h3>
			<?php
			$articles = get_posts( array( 'numberposts' => 4, 'post_status' => 'publish', 'has_password' => false, 'suppress_filters' => false ) );
			foreach ( $articles as $article ) {
				if ( 'hello-world' === $article->post_name || in_array( $article->post_title, array( 'سلام دنیا!', 'Hello world!' ), true ) ) {
					continue;
				}
				?>
				<a href="<?php echo esc_url( get_permalink( $article ) ); ?>">
					<time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d', $article ) ); ?>"><?php echo esc_html( get_the_date( 'd M', $article ) ); ?></time>
					<?php echo esc_html( get_the_title( $article ) ); ?>
				</a>
				<?php
				$has_articles = true;
			}
			if ( empty( $has_articles ) ) {
				// Fresh staging has no articles. Link to the public originals, never clone posts.
				foreach ( array( 'نقره با روکش طلا یا طلای واقعی؟', 'آیا نقره برای پوست شما مناسب است؟', 'تشخیص نقره اصل از بدل؟' ) as $title ) {
					$url = 'https://noghravi.com/' . rawurlencode( str_replace( ' ', '-', $title ) ) . '/';
					echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $title ) . '</a>';
				}
			}
			?>
		</section>
		<section>
			<h3>درباره ما</h3>
			<p>«نقراوی» راویِ درخششِ نقره در لحظه‌های خاص شماست. ما در نقراوی، هنرِ اصیل و ظرافتِ مدرن را در قالب زیورآلات نقره گرد هم آورده‌ایم تا خاطرات شما را ماندگارتر کنیم. نقره‌های ما، بازتابی از سلیقه و هویتِ شماست.</p>
			<div class="ng-foot-social">
				<a href="https://noghravi.ir/" rel="noopener noreferrer" target="_blank">نقراوی</a>
				<a href="https://www.instagram.com/noghravii/" rel="noopener noreferrer" target="_blank">اینستاگرام</a>
				<a href="https://ble.ir/noghravi" rel="noopener noreferrer" target="_blank">بله</a>
				<a href="https://t.me/noghravii" rel="noopener noreferrer" target="_blank">تلگرام</a>
			</div>
		</section>
		<section>
			<h3>مجوزها</h3>
			<?php if ( is_active_sidebar( 'ng-licenses' ) ) : ?>
				<?php dynamic_sidebar( 'ng-licenses' ); ?>
			<?php elseif ( 'noghravi.com' !== wp_parse_url( home_url(), PHP_URL_HOST ) ) : ?>
				<a href="https://noghravi.com/#footer" target="_blank" rel="noopener noreferrer">مشاهدهٔ مجوزها در سایت اصلی نقراوی</a>
			<?php endif; ?>
			<a href="<?php echo esc_url( ng_support_url() ); ?>"><?php echo ng_icon( 'headset' ); ?>پشتیبانی در بله</a>
			<?php if ( has_nav_menu( 'ng-guide' ) ) { $menu( 'ng-guide' ); } ?>
		</section>
	</div>
</div>
