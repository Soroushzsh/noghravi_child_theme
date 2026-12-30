<?php
/** Retain Flatsome's page hooks and the page's actual WooCommerce shortcode/content. */
defined( 'ABSPATH' ) || exit;
get_header();
do_action( 'flatsome_before_page' );
?>
<div id="content" class="ng-ac-page-content <?php echo ng_account_standalone_auth() ? 'ng-ac-auth-page' : 'ng-ac-inner-page'; ?>" role="main">
	<?php
	while ( have_posts() ) {
		the_post();
		do_action( 'flatsome_before_page_content' );
		the_content();
		do_action( 'flatsome_after_page_content' );
	}
	?>
</div>
<?php
do_action( 'flatsome_after_page' );
get_footer();
