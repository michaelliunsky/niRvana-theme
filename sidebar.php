<?php
$sidebars = _opt( 'sidebars', array() );
$context = pf_sidebar_context();
$visible_sidebars = array();
foreach ( $sidebars as $i => $sidebar ) {
	$show_on = isset( $sidebar['show_on'] ) && is_array( $sidebar['show_on'] ) ? $sidebar['show_on'] : array();
	if ( $context !== '' && in_array( $context, $show_on, true ) ) {
		$visible_sidebars[ $i ] = $sidebar;
	}
}
$sidebarContent = is_single() || is_page() ? get_the_naved_contentnav( get_the_content() ) : false;
if ( ! $visible_sidebars && ! $sidebarContent ) {
	return;
}
?>
<div pandaTab class="sidebarMenu" active-class=".active" sub-trigger="click" sub-class=".sub-menu">
	<ul class="menu">
		<?php if ( $sidebarContent ) : ?>
			<li data-id="sidebar-0" show-on-single show-on-page><a data-toggle="tooltip" data-placement="auto top" title="<?php _eopt( 'bookmark_tip', '文章目录' ); ?>"><i class="fas fa-bookmark"></i></a></li>
		<?php endif; ?>
		<?php foreach ( $visible_sidebars as $i => $sidebar ) : ?>
			<?php
			$dataId = 'sidebar-' . ( $i + 1 );
			$showString = '';
			foreach ( $sidebar['show_on'] as $item ) {
				$showString .= ' show-on-' . $item;
			}
			?>
			<li data-id="<?php echo $dataId; ?>" <?php echo $showString; ?>><a data-toggle="tooltip" data-placement="auto top" title="<?php echo $sidebar['name']; ?>"><?php echo $sidebar['icon'] ? $sidebar['icon'] : '　'; ?></a></li>
		<?php endforeach; ?>
	</ul>
</div>
<div class="sidebar-panels">
	<?php if ( $sidebarContent ) : ?>
		<aside data-id="sidebar-0" class="sidebar" style="display: none;">
			<h2 class="widgettitle"><?php _eopt( 'bookmark_tip', '文章目录' ); ?></h2>
			<?php echo $sidebarContent; ?>
		</aside>
	<?php endif; ?>
	<?php foreach ( $visible_sidebars as $i => $sidebar ) : ?>
		<aside data-id="sidebar-<?php echo $i + 1; ?>" class="sidebar" style="display: none;">
			<ul class="widget-list">
				<?php dynamic_sidebar( 'sidebar-' . ( $i + 1 ) ); ?>
			</ul>
		</aside>
	<?php endforeach; ?>
</div>
