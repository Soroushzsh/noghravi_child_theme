<?php
/** RTL category browser. One navigation tree for desktop and touch. */
defined( 'ABSPATH' ) || exit;

$roots = ng_category_tree();
if ( ! $roots ) {
	return; // Both triggers are ordinary shop links without the enhancement.
}
$link = static function ( $item, $title, $arrow = false ) {
	if ( ! $item['url'] ) {
		echo '<span>' . esc_html( $title ) . '</span>';
		return;
	}
	$blank = '_blank' === $item['target'];
	$rel   = trim( $item['rel'] . ( $blank ? ' noopener' : '' ) );
	?>
	<a href="<?php echo esc_url( $item['url'] ); ?>" <?php if ( $blank ) echo 'target="_blank"'; ?> <?php if ( $rel ) echo 'rel="' . esc_attr( $rel ) . '"'; ?>>
		<?php echo esc_html( $title ); ?>
		<?php if ( $arrow ) echo ng_icon( 'chevron' ); ?>
	</a>
	<?php
};
$descendants = static function ( $nodes ) use ( &$descendants, $link ) {
	if ( ! $nodes ) {
		return;
	}
	echo '<ul>';
	foreach ( $nodes as $node ) {
		echo '<li>';
		$link( $node, $node['label'] );
		$descendants( $node['children'] );
		echo '</li>';
	}
	echo '</ul>';
};
$sorts = array(
	'date'       => array( 'spark', 'جدیدترین‌ها' ),
	'popularity' => array( 'fire', 'پرفروش‌ترین‌ها' ),
	'price'      => array( 'ascending', 'ارزان‌ترین‌ها' ),
	'price-desc' => array( 'descending', 'گران‌ترین‌ها' ),
);
?>
<div class="ng-browse-shade" hidden></div>
<dialog id="ng-browse" aria-labelledby="ng-browse-title" dir="rtl">
	<div class="ng-browse-head">
		<strong id="ng-browse-title"><?php echo ng_icon( 'grid' ); ?>دسته‌بندی محصولات</strong>
		<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">همه محصولات <?php echo ng_icon( 'chevron' ); ?></a>
		<button type="button" aria-label="بستن" data-ng-close><?php echo ng_icon( 'close' ); ?></button>
	</div>
	<div class="ng-browse-body">
		<div class="ng-rail" role="tablist" aria-labelledby="ng-browse-title" aria-orientation="vertical">
			<?php foreach ( $roots as $index => $root ) : ?>
				<button type="button" role="tab" id="ng-tab-<?php echo (int) $index; ?>" aria-controls="ng-panel-<?php echo (int) $index; ?>"
					aria-selected="<?php echo $index ? 'false' : 'true'; ?>" tabindex="<?php echo $index ? '-1' : '0'; ?>">
					<?php if ( $root['image'] ) : ?>
						<img loading="lazy" src="<?php echo esc_url( $root['image'] ); ?>" alt="" width="34" height="34">
					<?php else : ?>
						<?php echo ng_icon( 'gem' ); ?>
					<?php endif; ?>
					<span><?php echo esc_html( $root['label'] ); ?></span>
					<?php echo ng_icon( 'chevron' ); ?>
				</button>
			<?php endforeach; ?>
		</div>
		<div class="ng-panes">
			<?php foreach ( $roots as $index => $root ) : ?>
				<section role="tabpanel" id="ng-panel-<?php echo (int) $index; ?>" aria-labelledby="ng-tab-<?php echo (int) $index; ?>" <?php if ( $index ) echo 'hidden'; ?>>
					<div class="ng-browse-all">
						<?php $link( $root, ( $root['url'] ? 'مشاهده همه ' : '' ) . $root['label'], true ); ?>
					</div>
					<?php if ( $root['children'] ) : ?>
						<div class="ng-browse-groups">
							<?php foreach ( $root['children'] as $group ) : ?>
								<div>
									<div class="ng-browse-heading"><?php $link( $group, $group['label'], true ); ?></div>
									<?php $descendants( $group['children'] ); ?>
								</div>
							<?php endforeach; ?>
						</div>
					<?php elseif ( $root['url'] && $root['is_category'] ) : ?>
						<div class="ng-browse-leaf">
							<div class="ng-browse-sort">
								<div class="ng-browse-heading">خرید بر اساس</div>
								<?php foreach ( $sorts as $order => list( $icon, $title ) ) : ?>
									<a href="<?php echo esc_url( add_query_arg( 'orderby', $order, $root['url'] ) ); ?>">
										<?php echo ng_icon( $icon ) . esc_html( $title ) . ng_icon( 'chevron' ); ?>
									</a>
								<?php endforeach; ?>
							</div>
							<?php if ( $root['image'] ) : ?>
								<img loading="lazy" src="<?php echo esc_url( $root['image'] ); ?>" alt="" width="300" height="300">
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>
		</div>
	</div>
</dialog>
