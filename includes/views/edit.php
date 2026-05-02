<?php
/**
 * Admin edit/add view — Custom CSS Manager v2.
 * @var object|null $snippet
 * @var array       $pages
 * @var array       $posts
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$is_edit          = ! empty( $snippet );
$title            = $is_edit ? $snippet->title            : '';
$css              = $is_edit ? $snippet->css              : "/* Your custom CSS here */\n.my-section {\n\n}";
$notes            = $is_edit ? ( $snippet->notes ?? '' )  : '';
$scope            = $is_edit ? $snippet->scope            : 'all';
$page_ids         = $is_edit ? array_filter( array_map( 'absint', explode( ',', $snippet->page_ids ) ) ) : array();
$section_selector = $is_edit ? ( $snippet->section_selector ?? '' ) : '';
$wrap_output      = $is_edit ? (bool) ( $snippet->wrap_output ?? 0 ) : false;
$enabled          = $is_edit ? (bool) $snippet->enabled   : true;
$priority         = $is_edit ? (int)  $snippet->priority  : 10;
$snippet_id       = $is_edit ? (int)  $snippet->id        : 0;

$all_content = array_merge(
	array_map( fn( $p ) => array( 'id' => $p->ID, 'title' => $p->post_title . ' (Page)', 'url' => get_permalink( $p->ID ) ), $pages ),
	array_map( fn( $p ) => array( 'id' => $p->ID, 'title' => $p->post_title . ' (Post)', 'url' => get_permalink( $p->ID ) ), $posts )
);
usort( $all_content, fn( $a, $b ) => strcmp( $a['title'], $b['title'] ) );

// Build page URL map for the section scanner
$page_url_map = array();
foreach ( $all_content as $item ) { $page_url_map[ $item['id'] ] = $item['url']; }
?>

<div class="wrap ccm-wrap">

	<div class="ccm-header">
		<div class="ccm-header__inner">
			<span class="ccm-header__icon dashicons dashicons-editor-code"></span>
			<h1 class="ccm-header__title">
				<?php echo $is_edit ? 'Edit Snippet' : 'Add New Snippet'; ?>
			</h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=custom-css-manager' ) ); ?>" class="ccm-btn ccm-btn--secondary">
				<span class="dashicons dashicons-arrow-left-alt"></span> Back
			</a>
		</div>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="ccm-edit-form">
		<?php wp_nonce_field( 'ccm_save_snippet' ); ?>
		<input type="hidden" name="action"     value="ccm_save_snippet">
		<input type="hidden" name="snippet_id" value="<?php echo esc_attr( $snippet_id ); ?>">

		<div class="ccm-edit-layout">

			<!-- ── MAIN COLUMN ── -->
			<div class="ccm-edit-main">

				<!-- Title + Notes -->
				<div class="ccm-card">
					<div class="ccm-card__header"><span class="dashicons dashicons-tag"></span> Snippet Details</div>
					<div class="ccm-card__body">
						<div class="ccm-field-group">
							<label class="ccm-label" for="ccm-title">Snippet Title <span class="ccm-required">*</span></label>
							<input type="text" id="ccm-title" name="title" class="ccm-input" value="<?php echo esc_attr( $title ); ?>" placeholder="e.g. Hero banner" required>
						</div>
						<div class="ccm-field-group">
							<label class="ccm-label" for="ccm-notes">Notes <span class="ccm-label__hint">Optional reminder for yourself</span></label>
							<textarea id="ccm-notes" name="notes" class="ccm-input" rows="2" placeholder="e.g. Fixes card alignment on mobile"><?php echo esc_textarea( $notes ); ?></textarea>
						</div>
					</div>
				</div>

				<!-- CSS Editor -->
				<div class="ccm-card">
					<div class="ccm-card__header">
						<span class="dashicons dashicons-editor-code"></span> CSS Code
						<span class="ccm-label__hint" style="margin-left:auto;">No &lt;style&gt; tags needed</span>
					</div>
					<div class="ccm-card__body ccm-card__body--flush">
						<div class="ccm-editor-wrap">
							<textarea id="ccm-css" name="css" class="ccm-code-editor" rows="22" spellcheck="false"><?php echo esc_textarea( $css ); ?></textarea>
						</div>
					</div>
				</div>

			</div><!-- /.ccm-edit-main -->

			<!-- ── SIDEBAR ── -->
			<div class="ccm-edit-sidebar">

				<!-- Save / Status -->
				<div class="ccm-card">
					<div class="ccm-card__header"><span class="dashicons dashicons-saved"></span> Publish</div>
					<div class="ccm-card__body">
						<div class="ccm-field-group ccm-field-group--row">
							<label class="ccm-toggle ccm-toggle--large">
								<input type="checkbox" name="enabled" id="ccm-enabled" class="ccm-toggle__input" value="1" <?php checked( $enabled ); ?>>
								<span class="ccm-toggle__slider"></span>
								<span class="ccm-toggle__label" id="ccm-enabled-label"><?php echo $enabled ? 'Active' : 'Inactive'; ?></span>
							</label>
						</div>
						<div class="ccm-field-group">
							<label class="ccm-label" for="ccm-priority">Load Priority <span class="ccm-label__hint">Lower = first</span></label>
							<input type="number" id="ccm-priority" name="priority" class="ccm-input ccm-input--small" value="<?php echo esc_attr( $priority ); ?>" min="1" max="999">
						</div>
					</div>
					<div class="ccm-card__footer">
						<button type="submit" class="ccm-btn ccm-btn--primary ccm-btn--full">
							<span class="dashicons dashicons-yes-alt"></span>
							<?php echo $is_edit ? 'Update Snippet' : 'Save Snippet'; ?>
						</button>
					</div>
				</div>

				<!-- ── SCOPE CARD ── -->
				<div class="ccm-card">
					<div class="ccm-card__header"><span class="dashicons dashicons-admin-site"></span> Apply To</div>
					<div class="ccm-card__body">

						<div class="ccm-scope-options">

							<!-- ALL PAGES -->
							<label class="ccm-radio-option <?php echo 'all' === $scope ? 'ccm-radio-option--active' : ''; ?>">
								<input type="radio" name="scope" value="all" class="ccm-radio-option__input js-ccm-scope" <?php checked( $scope, 'all' ); ?>>
								<span class="ccm-radio-option__icon dashicons dashicons-admin-site-alt3"></span>
								<div>
									<strong>All Pages</strong>
									<small>Load on every page of the site.</small>
								</div>
							</label>

							<!-- SPECIFIC PAGES -->
							<label class="ccm-radio-option <?php echo 'specific' === $scope ? 'ccm-radio-option--active' : ''; ?>">
								<input type="radio" name="scope" value="specific" class="ccm-radio-option__input js-ccm-scope" <?php checked( $scope, 'specific' ); ?>>
								<span class="ccm-radio-option__icon dashicons dashicons-admin-page"></span>
								<div>
									<strong>Specific Pages</strong>
									<small>Choose which pages or posts.</small>
								</div>
							</label>

							<!-- SECTION -->
							<label class="ccm-radio-option <?php echo 'section' === $scope ? 'ccm-radio-option--active' : ''; ?> ccm-radio-option--section">
								<input type="radio" name="scope" value="section" class="ccm-radio-option__input js-ccm-scope" <?php checked( $scope, 'section' ); ?>>
								<span class="ccm-radio-option__icon dashicons dashicons-layout"></span>
								<div>
									<strong>Section / Element <span class="ccm-badge-new">NEW</span></strong>
									<small>Target a CSS selector within a page.</small>
								</div>
							</label>

						</div><!-- /.ccm-scope-options -->

						<!-- Page selector (specific + section) -->
						<div id="ccm-page-selector" class="ccm-page-selector <?php echo 'all' === $scope ? 'ccm-hidden' : ''; ?>">
							<label class="ccm-label">Select Pages / Posts</label>
							<div class="ccm-search-box">
								<input type="text" id="ccm-page-search" class="ccm-input ccm-input--search-right" placeholder="Filter pages…">
								<span class="dashicons dashicons-search"></span>
							</div>
							<ul class="ccm-page-list" id="ccm-page-list">
								<?php foreach ( $all_content as $item ) : ?>
								<li class="ccm-page-list__item" data-title="<?php echo esc_attr( strtolower( $item['title'] ) ); ?>"
								    data-id="<?php echo esc_attr( $item['id'] ); ?>"
								    data-url="<?php echo esc_url( $item['url'] ); ?>">
									<label class="ccm-checkbox">
										<input type="checkbox" name="page_ids[]" value="<?php echo esc_attr( $item['id'] ); ?>" <?php checked( in_array( $item['id'], $page_ids, true ) ); ?>>
										<span class="ccm-checkbox__label"><?php echo esc_html( $item['title'] ); ?></span>
									</label>
								</li>
								<?php endforeach; ?>
							</ul>
						</div>

						<!-- ── SECTION TARGETING PANEL ── -->
						<div id="ccm-section-panel" class="<?php echo 'section' !== $scope ? 'ccm-hidden' : ''; ?>">

							<div class="ccm-section-divider">Section Targeting</div>

							<!-- Selector input -->
							<div class="ccm-field-group">
								<label class="ccm-label" for="ccm-section-selector">
									CSS Selector(s)
									<span class="ccm-label__hint">e.g. #hero, .amenities-grid</span>
								</label>
								<input type="text" id="ccm-section-selector" name="section_selector"
								       class="ccm-input ccm-selector-input"
								       value="<?php echo esc_attr( $section_selector ); ?>"
								       placeholder="#section-id or .class-name">
								<p class="ccm-field-hint">Separate multiple selectors with commas. Use <code>#id</code> for elements with an ID, <code>.class</code> for class names.</p>
							</div>

							<!-- Scan page button -->
							<div class="ccm-field-group">
								<button type="button" class="ccm-btn ccm-btn--outline ccm-btn--full" id="ccm-scan-btn">
									<span class="dashicons dashicons-search"></span>
									<span id="ccm-scan-text">Scan Page for Sections</span>
								</button>
								<p class="ccm-field-hint">Select a page above first, then click to scan it for available IDs and class names.</p>
							</div>

							<!-- Section results -->
							<div id="ccm-section-results" class="ccm-section-results ccm-hidden">
								<div class="ccm-section-results__tabs">
									<button type="button" class="ccm-sr-tab active" data-tab="ids">IDs</button>
									<button type="button" class="ccm-sr-tab" data-tab="classes">Classes</button>
								</div>
								<div class="ccm-sr-search-wrap">
									<input type="text" class="ccm-input ccm-input--search" id="ccm-sr-search" placeholder="Filter…">
								</div>
								<div class="ccm-sr-list" id="ccm-sr-ids"></div>
								<div class="ccm-sr-list ccm-hidden" id="ccm-sr-classes"></div>
								<p class="ccm-sr-hint">Click any item to add it to the selector field.</p>
							</div>

							<!-- Wrap option -->
							<div class="ccm-field-group ccm-wrap-option">
								<label class="ccm-checkbox">
									<input type="checkbox" name="wrap_output" id="ccm-wrap-output" value="1" <?php checked( $wrap_output ); ?>>
									<span class="ccm-checkbox__label">
										<strong>Auto-wrap CSS rules</strong><br>
										<small>Automatically prefix each rule with the selector above. Useful when you write plain property: value pairs.</small>
									</span>
								</label>
							</div>

							<!-- Visual preview of what will be output -->
							<div class="ccm-output-preview" id="ccm-output-preview">
								<div class="ccm-output-preview__header">
									<span class="dashicons dashicons-visibility"></span> Output Preview
								</div>
								<pre id="ccm-output-preview__code" class="ccm-output-preview__code">/* Select a scope and enter a CSS selector to see a preview */</pre>
							</div>

						</div><!-- /#ccm-section-panel -->

					</div><!-- /.ccm-card__body -->
				</div><!-- /.ccm-card (Apply To) -->

			</div><!-- /.ccm-edit-sidebar -->
		</div><!-- /.ccm-edit-layout -->
	</form>
</div>
