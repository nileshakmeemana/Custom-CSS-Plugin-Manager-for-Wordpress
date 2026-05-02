<?php
/**
 * Admin list view — Custom CSS Manager v2.
 * @var array $snippets
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$scope_labels = array(
	'all'      => array( 'label' => 'All Pages',     'icon' => 'admin-site',  'badge' => 'all' ),
	'specific' => array( 'label' => 'Specific Pages', 'icon' => 'admin-page',  'badge' => 'specific' ),
	'section'  => array( 'label' => 'Section',        'icon' => 'layout',      'badge' => 'section' ),
);
?>
<div class="wrap ccm-wrap">

	<div class="ccm-header">
		<div class="ccm-header__inner">
			<span class="ccm-header__icon dashicons dashicons-editor-code"></span>
			<h1 class="ccm-header__title"><?php esc_html_e( 'Custom CSS Manager', 'custom-css-manager' ); ?></h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=custom-css-manager-new' ) ); ?>" class="ccm-btn ccm-btn--primary">
				<span class="dashicons dashicons-plus-alt2"></span>
				<?php esc_html_e( 'Add New Snippet', 'custom-css-manager' ); ?>
			</a>
		</div>
	</div>

	<?php if ( empty( $snippets ) ) : ?>
	<div class="ccm-empty">
		<span class="dashicons dashicons-editor-code ccm-empty__icon"></span>
		<h2><?php esc_html_e( 'No CSS snippets yet', 'custom-css-manager' ); ?></h2>
		<p><?php esc_html_e( 'Add your first custom CSS snippet to style any page, section, or the whole site.', 'custom-css-manager' ); ?></p>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=custom-css-manager-new' ) ); ?>" class="ccm-btn ccm-btn--primary ccm-btn--large">
			<?php esc_html_e( 'Add Your First Snippet', 'custom-css-manager' ); ?>
		</a>
	</div>
	<?php else : ?>

	<!-- Filter bar -->
	<div class="ccm-filter-bar">
		<button class="ccm-filter-btn active" data-filter="all">All <span class="ccm-filter-count"><?php echo count( $snippets ); ?></span></button>
		<?php
		$scope_counts = array( 'all' => 0, 'specific' => 0, 'section' => 0 );
		foreach ( $snippets as $s ) { $scope_counts[ $s->scope ] = ( $scope_counts[ $s->scope ] ?? 0 ) + 1; }
		$filter_map = array( 'all' => 'All Pages', 'specific' => 'Specific Pages', 'section' => 'Sections' );
		foreach ( $filter_map as $scope => $label ) :
			if ( ! $scope_counts[ $scope ] ) continue;
		?>
		<button class="ccm-filter-btn" data-filter="<?php echo esc_attr( $scope ); ?>"><?php echo esc_html( $label ); ?> <span class="ccm-filter-count"><?php echo $scope_counts[ $scope ]; ?></span></button>
		<?php endforeach; ?>
	</div>

	<div class="ccm-snippets-grid" id="ccm-snippets-grid">
		<?php foreach ( $snippets as $snippet ) :
			$enabled  = (bool) $snippet->enabled;
			$meta     = $scope_labels[ $snippet->scope ] ?? $scope_labels['all'];
			$delete_url = wp_nonce_url( add_query_arg( array( 'action' => 'ccm_delete_snippet', 'id' => $snippet->id ), admin_url( 'admin-post.php' ) ), 'ccm_delete_' . $snippet->id );
			$edit_url   = add_query_arg( array( 'page' => 'custom-css-manager', 'edit' => $snippet->id ), admin_url( 'admin.php' ) );

			// Page names for specific/section scope
			$page_names = '';
			if ( $snippet->page_ids ) {
				$ids   = array_filter( array_map( 'absint', explode( ',', $snippet->page_ids ) ) );
				$names = array_filter( array_map( function( $id ) { return get_the_title( $id ); }, $ids ) );
				$page_names = implode( ', ', $names );
			}
		?>
		<div class="ccm-snippet-card <?php echo $enabled ? 'ccm-snippet-card--active' : 'ccm-snippet-card--inactive'; ?>"
		     data-id="<?php echo esc_attr( $snippet->id ); ?>"
		     data-scope="<?php echo esc_attr( $snippet->scope ); ?>">

			<?php if ( $enabled ) : ?><div class="ccm-snippet-card__bar"></div><?php endif; ?>

			<div class="ccm-snippet-card__header">
				<div class="ccm-snippet-card__meta">
					<span class="ccm-badge ccm-badge--<?php echo esc_attr( $meta['badge'] ); ?>">
						<span class="dashicons dashicons-<?php echo esc_attr( $meta['icon'] ); ?>"></span>
						<?php echo esc_html( $meta['label'] ); ?>
					</span>
					<span class="ccm-badge ccm-badge--priority">P: <?php echo (int) $snippet->priority; ?></span>
				</div>
				<label class="ccm-toggle" title="Toggle on/off">
					<input type="checkbox" class="ccm-toggle__input js-ccm-toggle" data-id="<?php echo esc_attr( $snippet->id ); ?>" <?php checked( $enabled ); ?>>
					<span class="ccm-toggle__slider"></span>
					<span class="ccm-toggle__label"><?php echo $enabled ? 'Active' : 'Inactive'; ?></span>
				</label>
			</div>

			<div class="ccm-snippet-card__body">
				<h3 class="ccm-snippet-card__title">
					<a href="<?php echo esc_url( $edit_url ); ?>"><?php echo $snippet->title ? esc_html( $snippet->title ) : '(Untitled)'; ?></a>
				</h3>

				<?php if ( $page_names ) : ?>
				<p class="ccm-snippet-card__pages">
					<span class="dashicons dashicons-admin-page"></span> <?php echo esc_html( $page_names ); ?>
				</p>
				<?php endif; ?>

				<?php if ( 'section' === $snippet->scope && $snippet->section_selector ) : ?>
				<p class="ccm-snippet-card__selector">
					<span class="dashicons dashicons-layout"></span>
					<code><?php echo esc_html( mb_strimwidth( $snippet->section_selector, 0, 60, '…' ) ); ?></code>
				</p>
				<?php endif; ?>

				<?php if ( $snippet->notes ) : ?>
				<p class="ccm-snippet-card__notes"><?php echo esc_html( mb_strimwidth( $snippet->notes, 0, 80, '…' ) ); ?></p>
				<?php endif; ?>

				<div class="ccm-snippet-card__preview">
					<pre><code><?php echo esc_html( mb_strimwidth( $snippet->css, 0, 140, '…' ) ); ?></code></pre>
				</div>
			</div>

			<div class="ccm-snippet-card__footer">
				<a href="<?php echo esc_url( $edit_url ); ?>" class="ccm-btn ccm-btn--sm ccm-btn--secondary">
					<span class="dashicons dashicons-edit"></span> Edit
				</a>
				<a href="<?php echo esc_url( $delete_url ); ?>" class="ccm-btn ccm-btn--sm ccm-btn--danger js-ccm-delete">
					<span class="dashicons dashicons-trash"></span> Delete
				</a>
				<span class="ccm-snippet-card__date"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $snippet->updated_at ) ); ?></span>
			</div>

		</div>
		<?php endforeach; ?>
	</div>

	<?php endif; ?>
</div>
