<?php
defined( 'ABSPATH' ) || exit;

final class ASABA_Audit {
	private const TYPES = array( 'inline', 'manual', 'classes', 'colours', 'pixels' );
	private const JOB_PREFIX = 'asaba_job_';
	private const ACTIVE_PREFIX = 'asaba_active_';

	public static function init(): void {
		register_activation_hook( ASABA_FILE, array( __CLASS__, 'activate' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
		add_action( 'wp_ajax_asaba_start', array( __CLASS__, 'start' ) );
		add_action( 'wp_ajax_asaba_status', array( __CLASS__, 'status' ) );
		add_action( 'wp_ajax_asaba_inline_action', array( __CLASS__, 'inline_action' ) );
		add_action( 'wp_ajax_asaba_class_action', array( __CLASS__, 'class_action' ) );
		add_action( 'asaba_scan_batch', array( __CLASS__, 'scan_batch' ), 10, 2 );
	}

	private static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'asaba_findings';
	}

	public static function activate(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta( "CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			report varchar(16) NOT NULL,
			run_id varchar(40) NOT NULL,
			post_id bigint(20) unsigned NOT NULL,
			block_path varchar(255) NOT NULL,
			block_name varchar(190) NOT NULL,
			detail text NOT NULL,
			PRIMARY KEY  (id),
			KEY report_run (report,run_id),
			KEY post_path (post_id,block_path)
		) $charset;" );
	}

	private static function allowed_type( $type ): bool {
		return in_array( $type, self::TYPES, true );
	}

	private static function can_manage(): bool {
		return current_user_can( 'edit_pages' );
	}

	public static function menu(): void {
		add_menu_page( 'AI Block Audit', 'AI Block Audit', 'edit_pages', 'asaba-inline', array( __CLASS__, 'page' ), 'dashicons-search', 58 );
		add_submenu_page( 'asaba-inline', 'Inline CSS', 'Inline CSS', 'edit_pages', 'asaba-inline', array( __CLASS__, 'page' ) );
		add_submenu_page( 'asaba-inline', 'Manual CSS', 'Manual CSS', 'edit_pages', 'asaba-manual', array( __CLASS__, 'page' ) );
		add_submenu_page( 'asaba-inline', 'Classes', 'Classes', 'edit_pages', 'asaba-classes', array( __CLASS__, 'page' ) );
		add_submenu_page( 'asaba-inline', 'Colours', 'Colours', 'edit_pages', 'asaba-colours', array( __CLASS__, 'page' ) );
		add_submenu_page( 'asaba-inline', 'Pixels', 'Pixels', 'edit_pages', 'asaba-pixels', array( __CLASS__, 'page' ) );
	}

	public static function admin_assets( $hook ): void {
		if ( false === strpos( $hook, 'asaba-' ) ) {
			return;
		}
		wp_enqueue_style( 'asaba-admin', plugins_url( 'assets/admin.css', ASABA_FILE ), array(), ASABA_VERSION );
		wp_enqueue_script( 'asaba-admin', plugins_url( 'assets/admin.js', ASABA_FILE ), array(), ASABA_VERSION, true );
		wp_add_inline_script( 'asaba-admin', 'window.asabaAdmin=' . wp_json_encode( array(
			'ajax' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'asaba_scan' ),
		) ) . ';', 'before' );
	}

	public static function editor_assets(): void {
		if ( ! self::can_manage() ) {
			return;
		}
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || 'page' !== $post->post_type ) { return; }
		$map = array();
		$class_map = array();
		$count = 0;
		$blocks = self::editor_blocks( parse_blocks( $post->post_content ) );
		self::walk( $blocks, '', 'inline', static function ( $path, $name, $detail ) use ( &$map ) { $map[ $path ] = array( 'detail' => $detail, 'canAct' => true ); }, $count );
		self::walk( $blocks, '', 'manual', static function ( $path, $name, $detail ) use ( &$map ) { $map[ $path ] = array( 'detail' => $detail, 'canAct' => false ); }, $count );
		self::walk( $blocks, '', 'classes', static function ( $path, $name, $detail ) use ( &$class_map ) { $class_map[ $path ] = $detail; }, $count );
		wp_enqueue_script( 'asaba-editor', plugins_url( 'assets/editor.js', ASABA_FILE ), array( 'wp-element', 'wp-hooks', 'wp-compose', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-data', 'wp-notices' ), ASABA_VERSION, true );
		wp_enqueue_style( 'asaba-editor', plugins_url( 'assets/editor.css', ASABA_FILE ), array(), ASABA_VERSION );
		wp_add_inline_script( 'asaba-editor', 'window.asabaEditor=' . wp_json_encode( array(
			'ajax' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'asaba_editor' ),
			'postId' => $post_id,
			'contentHash' => hash( 'sha256', $post->post_content ),
			'inlineMap' => $map,
			'classMap' => $class_map,
		) ) . ';', 'before' );
	}

	private static function type_from_page(): string {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$type = str_replace( 'asaba-', '', $page );
		return self::allowed_type( $type ) ? $type : 'inline';
	}

	private static function display_path( string $path ): string {
		return implode( '/', array_map( static function ( $index ) { return (string) ( (int) $index + 1 ); }, explode( '/', $path ) ) );
	}

	public static function page(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'You cannot view this report.', 'as-ai-block-audit' ) );
		}
		$type = self::type_from_page();
		$labels = array( 'inline' => 'Inline CSS', 'manual' => 'Manual CSS', 'classes' => 'Classes', 'colours' => 'Colours', 'pixels' => 'Pixels' );
		$descriptions = array(
			'inline' => 'Unmatched inline CSS on a block’s outer element that can be copied or deleted in the editor.',
			'manual' => 'Unmatched inline CSS mixed with native settings or on inner elements. Review these blocks manually; automated changes are unavailable.',
			'classes' => 'Custom classes on a block’s outer HTML element that are absent from its Advanced class setting.',
			'colours' => 'Literal colour values in block Additional CSS. Review these against your palette manually.',
			'pixels' => 'Pixel values in block Additional CSS. Review these against your spacing and type scale manually.',
		);
		$job = get_option( self::JOB_PREFIX . $type );
		$active = get_option( self::ACTIVE_PREFIX . $type );
		global $wpdb;
		$table = self::table();
		$paged = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
		$per_page = 100;
		$rows = $active ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE report=%s AND run_id=%s ORDER BY post_id,block_path LIMIT %d OFFSET %d", $type, $active, $per_page, ( $paged - 1 ) * $per_page ) ) : array();
		$count = $active ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE report=%s AND run_id=%s", $type, $active ) ) : 0;
		?>
		<div class="wrap asaba-wrap" data-report="<?php echo esc_attr( $type ); ?>">
			<h1>AI Block Audit</h1>
			<nav class="nav-tab-wrapper" aria-label="Audit reports">
				<?php foreach ( $labels as $key => $label ) : ?>
					<a class="nav-tab <?php echo $key === $type ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=asaba-' . $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div class="asaba-header"><div><h2><?php echo esc_html( $labels[ $type ] ); ?></h2><p><?php echo esc_html( $descriptions[ $type ] ); ?></p></div><button type="button" class="button button-primary" id="asaba-scan">Scan now</button></div>
			<div id="asaba-progress" class="asaba-progress" role="status" aria-live="polite" <?php echo is_array( $job ) && 'running' === ( $job['status'] ?? '' ) ? '' : 'hidden'; ?>><div class="asaba-progress-top"><strong id="asaba-progress-label">Scanning pages…</strong><span id="asaba-progress-count"></span></div><progress id="asaba-progress-bar" max="100" value="0"></progress></div>
			<div id="asaba-message" role="status" aria-live="polite"></div>
			<?php if ( $active && ( ! is_array( $job ) || ( $job['scanner_version'] ?? '' ) !== ASABA_SCANNER_VERSION ) ) : ?><div class="notice notice-info inline"><p>These results use an older scanner. Select <strong>Scan now</strong> to refresh them with the current native-control checks.</p></div><?php endif; ?>
			<h2>Last completed scan</h2>
			<?php if ( ! $active ) : ?><p>Run a scan to find affected blocks.</p><?php else : ?>
				<p><?php echo esc_html( sprintf( '%d affected blocks.', $count ) ); ?></p>
				<p class="description">Block paths start at 1. Each number is the block’s position inside the preceding block.</p>
				<?php $parsed_pages = array(); ?>
				<div class="asaba-table-scroll"><table class="widefat striped"><thead><tr><th scope="col">Page</th><th scope="col">Block path</th><th scope="col">Found</th><th scope="col">Edit</th></tr></thead><tbody>
				<?php foreach ( $rows as $row ) :
					$post = get_post( $row->post_id );
					if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) { continue; }
					$needs_rescan = ! is_array( $job ) || ( $job['scanner_version'] ?? '' ) !== ASABA_SCANNER_VERSION || ( $job['status'] ?? '' ) !== 'complete';
					if ( ! $needs_rescan ) {
						if ( ! isset( $parsed_pages[ $post->ID ] ) ) { $parsed_pages[ $post->ID ] = self::editor_blocks( parse_blocks( $post->post_content ) ); }
						$current = self::path_block( $parsed_pages[ $post->ID ], array_map( 'intval', explode( '/', $row->block_path ) ) );
						$needs_rescan = ! $current || ( $current['blockName'] ?? 'core/freeform' ) !== $row->block_name || self::finding_detail( $current, $type ) !== $row->detail;
					}
					$url = add_query_arg( array( 'asaba_path' => $row->block_path, 'asaba_name' => $row->block_name ), get_edit_post_link( $post->ID, 'raw' ) );
					?><tr><td><a href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( get_the_title( $post ) ?: '(untitled)' ); ?><span class="screen-reader-text"> (opens in new tab)</span></a></td><td><code><?php echo esc_html( self::display_path( $row->block_path ) ); ?></code><br><?php echo esc_html( $row->block_name ); ?></td><td><code><?php echo esc_html( $row->detail ); ?></code></td><td><?php if ( $needs_rescan ) : ?>Rescan to locate<?php else : ?><a class="button" href="<?php echo esc_url( $url ); ?>">Open block</a><?php endif; ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
				<?php if ( $count > $per_page ) : ?><div class="tablenav"><div class="tablenav-pages"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => (int) ceil( $count / $per_page ), 'prev_text' => '‹ Previous', 'next_text' => 'Next ›' ) ) ); ?></div></div><?php endif; ?>
			<?php endif; ?>
		</div><?php
	}

	private static function ajax_guard(): void {
		if ( ! self::can_manage() || ! check_ajax_referer( 'asaba_scan', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'You cannot run this scan.' ), 403 );
		}
	}

	public static function start(): void {
		self::ajax_guard();
		$type = isset( $_POST['report'] ) ? sanitize_key( wp_unslash( $_POST['report'] ) ) : '';
		if ( ! self::allowed_type( $type ) ) { wp_send_json_error( array( 'message' => 'Unknown report.' ), 400 ); }
		$old = get_option( self::JOB_PREFIX . $type );
		if ( is_array( $old ) && 'running' === ( $old['status'] ?? '' ) && time() - (int) ( $old['updated'] ?? 0 ) < 300 ) {
			wp_send_json_success( $old );
		}
		global $wpdb;
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='page' AND post_status NOT IN ('trash','auto-draft','inherit')" );
		$job = array( 'run_id' => wp_generate_uuid4(), 'status' => 'running', 'cursor' => 0, 'total' => $total, 'checked' => 0, 'blocks' => 0, 'found' => 0, 'updated' => time(), 'error' => '', 'scanner_version' => ASABA_SCANNER_VERSION );
		update_option( self::JOB_PREFIX . $type, $job, false );
		self::schedule( $type, $job['run_id'] );
		wp_send_json_success( $job );
	}

	private static function schedule( string $type, string $run_id ): void {
		$scheduled = wp_schedule_single_event( time(), 'asaba_scan_batch', array( $type, $run_id ) );
		if ( ! $scheduled ) {
			$job = get_option( self::JOB_PREFIX . $type );
			if ( is_array( $job ) && $job['run_id'] === $run_id ) {
				$job['status'] = 'error';
				$job['error'] = 'WordPress could not schedule the next scan batch.';
				update_option( self::JOB_PREFIX . $type, $job, false );
			}
			return;
		}
		if ( function_exists( 'spawn_cron' ) ) { spawn_cron( time() ); }
	}

	public static function status(): void {
		self::ajax_guard();
		$type = isset( $_POST['report'] ) ? sanitize_key( wp_unslash( $_POST['report'] ) ) : '';
		if ( ! self::allowed_type( $type ) ) { wp_send_json_error( array( 'message' => 'Unknown report.' ), 400 ); }
		$job = get_option( self::JOB_PREFIX . $type, array( 'status' => 'idle' ) );
		if ( is_array( $job ) && 'running' === ( $job['status'] ?? '' ) && time() - (int) ( $job['updated'] ?? 0 ) > 300 ) {
			$job['status'] = 'error';
			$job['error'] = 'The background scan stopped updating. Check WordPress Cron, then run it again.';
			update_option( self::JOB_PREFIX . $type, $job, false );
		}
		wp_send_json_success( $job );
	}

	public static function scan_batch( string $type, string $run_id ): void {
		if ( ! self::allowed_type( $type ) ) { return; }
		$job = get_option( self::JOB_PREFIX . $type );
		if ( ! is_array( $job ) || $job['run_id'] !== $run_id || 'running' !== $job['status'] ) { return; }
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ID > %d AND post_type='page' AND post_status NOT IN ('trash','auto-draft','inherit') ORDER BY ID ASC LIMIT 20", $job['cursor'] ) );
		if ( ! $ids ) {
			self::complete( $type, $job );
			return;
		}
		$table = self::table();
		foreach ( $ids as $post_id ) {
			$post = get_post( (int) $post_id );
			$job['cursor'] = (int) $post_id;
			++$job['checked'];
			if ( ! $post ) { continue; }
			self::walk( parse_blocks( $post->post_content ), '', $type, function ( $path, $name, $detail ) use ( $wpdb, $table, $type, $run_id, $post_id, &$job ) {
				$wpdb->insert( $table, array( 'report' => $type, 'run_id' => $run_id, 'post_id' => (int) $post_id, 'block_path' => $path, 'block_name' => $name, 'detail' => $detail ), array( '%s', '%s', '%d', '%s', '%s', '%s' ) );
				++$job['found'];
			}, $job['blocks'] );
		}
		$job['updated'] = time();
		update_option( self::JOB_PREFIX . $type, $job, false );
		if ( count( $ids ) < 20 ) { self::complete( $type, $job ); }
		else { self::schedule( $type, $run_id ); }
	}

	private static function complete( string $type, array $job ): void {
		global $wpdb;
		$previous = get_option( self::ACTIVE_PREFIX . $type );
		update_option( self::ACTIVE_PREFIX . $type, $job['run_id'], false );
		$job['status'] = 'complete';
		$job['updated'] = time();
		update_option( self::JOB_PREFIX . $type, $job, false );
		if ( $previous && $previous !== $job['run_id'] ) {
			$wpdb->delete( self::table(), array( 'report' => $type, 'run_id' => $previous ), array( '%s', '%s' ) );
		}
	}

	private static function own_html( array $block ): string {
		$parts = $block['innerContent'] ?? array();
		return implode( '', array_filter( $parts, 'is_string' ) );
	}

	private static function editor_blocks( array $blocks ): array {
		$visible = array();
		foreach ( $blocks as $block ) {
			// The PHP parser includes whitespace-only freeform fragments between blocks.
			// Gutenberg omits them from List View and from getBlocks().
			if ( empty( $block['blockName'] ) && '' === trim( $block['innerHTML'] ?? '' ) ) { continue; }
			if ( ! empty( $block['innerBlocks'] ) ) {
				$block['innerBlocks'] = self::editor_blocks( $block['innerBlocks'] );
			}
			$visible[] = $block;
		}
		return $visible;
	}

	private static function inline_style_entries( string $html ): array {
		$entries = array();
		if ( preg_match_all( '/<([a-z][\w:-]*)\b[^>]*>/is', $html, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $match ) {
				if ( ! preg_match( '/\sstyle\s*=\s*(["\'])(.*?)\1/is', $match[0], $attribute ) ) { continue; }
				$style = trim( html_entity_decode( $attribute[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				if ( '' !== $style ) { $entries[] = array( 'tag' => strtolower( $match[1] ), 'htmlTag' => $match[0], 'style' => $style ); }
			}
		}
		return $entries;
	}

	private static function inline_styles( string $html ): array {
		return array_column( self::inline_style_entries( $html ), 'style' );
	}

	private static function normalized_value( string $value ): string {
		$value = trim( str_replace( array( '\\:', '\\/' ), array( ':', '/' ), $value ) );
		if ( preg_match( '/^var:preset\|([a-z][a-z0-9-]*)\|([a-z0-9_-]+)$/i', $value, $preset ) ) {
			$slug = function_exists( '_wp_to_kebab_case' ) ? _wp_to_kebab_case( $preset[2] ) : strtolower( preg_replace( '/([a-z0-9])([A-Z])/', '$1-$2', $preset[2] ) );
			$value = 'var(--wp--preset--' . strtolower( $preset[1] ) . '--' . $slug . ')';
		}
		if ( preg_match( '/^url\(\s*(["\']?)(.*?)\1\s*\)$/is', $value, $url ) ) { $value = $url[2]; }
		return preg_replace( '/\s+/', '', strtolower( $value ) );
	}

	private static function saved_attributes( array $block ): array {
		$attributes = $block['attrs'] ?? array();
		if ( class_exists( 'WP_Block_Type_Registry' ) && ! empty( $block['blockName'] ) ) {
			$type = WP_Block_Type_Registry::get_instance()->get_registered( $block['blockName'] );
			if ( $type && is_array( $type->attributes ) ) {
				foreach ( $type->attributes as $name => $definition ) {
					if ( ! array_key_exists( $name, $attributes ) && is_array( $definition ) && array_key_exists( 'default', $definition ) ) {
						$attributes[ $name ] = $definition['default'];
					}
				}
			}
		}
		return $attributes;
	}

	private static function attribute_values( array $attributes ): array {
		$values = array();
		foreach ( $attributes as $key => $value ) {
			if ( 'css' === $key ) { continue; } // Additional CSS is the audit input, not a native control.
			if ( is_array( $value ) ) {
				$values += self::attribute_values( $value );
			} elseif ( is_scalar( $value ) && ! is_bool( $value ) ) {
				$normalized = self::normalized_value( (string) $value );
				if ( '' !== $normalized ) { $values[ $normalized ] = true; }
				$unit_key = $key . 'Unit';
				if ( is_numeric( $value ) && isset( $attributes[ $unit_key ] ) && is_scalar( $attributes[ $unit_key ] ) ) {
					$values[ self::normalized_value( (string) $value . (string) $attributes[ $unit_key ] ) ] = true;
				}
			}
		}
		return $values;
	}

	private static function block_inline_styles( array $block ): array {
		$native_values = self::attribute_values( self::saved_attributes( $block ) );
		$focal = $block['attrs']['focalPoint'] ?? null;
		$native_focal_position = 'core/cover' === ( $block['blockName'] ?? '' )
			&& is_array( $focal ) && isset( $focal['x'], $focal['y'] )
			&& is_numeric( $focal['x'] ) && is_numeric( $focal['y'] )
			? round( (float) $focal['x'] * 100 ) . '% ' . round( (float) $focal['y'] * 100 ) . '%'
			: null;
		$unmatched_styles = array();
		foreach ( self::inline_style_entries( self::own_html( $block ) ) as $entry ) {
			$style = $entry['style'];
			$unmatched = array();
			$matched = false;
			$cover_background = 'core/cover' === ( $block['blockName'] ?? '' )
				&& preg_match( '/(?:^|;)\s*background-image\s*:\s*(url\([^)]*\))/i', $style, $background )
				&& isset( $native_values[ self::normalized_value( $background[1] ) ] );
			foreach ( explode( ';', $style ) as $declaration ) {
				if ( false === strpos( $declaration, ':' ) ) {
					if ( '' !== trim( $declaration ) ) { $unmatched[] = trim( $declaration ); }
					continue;
				}
				list( $property, $value ) = explode( ':', $declaration, 2 );
				$native_default_position = $cover_background && 'background-position' === strtolower( trim( $property ) ) && '50%50%' === self::normalized_value( $value );
				$cover_focal_position = null !== $native_focal_position
					&& ( ( 'object-position' === strtolower( trim( $property ) ) && in_array( $entry['tag'], array( 'img', 'video' ), true ) )
						|| ( 'background-position' === strtolower( trim( $property ) ) && 'div' === $entry['tag'] ) )
					&& self::normalized_value( $value ) === self::normalized_value( $native_focal_position );
				$image_height_auto = 'core/image' === ( $block['blockName'] ?? '' )
					&& 'img' === $entry['tag']
					&& 'height' === strtolower( trim( $property ) )
					&& 'auto' === self::normalized_value( $value )
					&& array_key_exists( 'width', $block['attrs'] ?? array() )
					&& ( ! isset( $block['attrs']['height'] ) || 'auto' === $block['attrs']['height'] );
				$font_awesome_icon_size = 'svg' === $entry['tag']
					&& 'font-size' === strtolower( trim( $property ) )
					&& '1em' === self::normalized_value( $value )
					&& preg_match( '/\bdata-icon\s*=/', $entry['htmlTag'] )
					&& preg_match( '/\bclass\s*=\s*(["\'])[^"\']*\bsvg-inline--fa\b[^"\']*\1/i', $entry['htmlTag'] );
				if ( $native_default_position || $cover_focal_position || $image_height_auto || $font_awesome_icon_size || isset( $native_values[ self::normalized_value( $value ) ] ) ) { $matched = true; }
				else { $unmatched[] = trim( $declaration ); }
			}
			if ( $unmatched ) { $unmatched_styles[] = $matched ? implode( ';', $unmatched ) : $style; }
		}
		return $unmatched_styles;
	}

	private static function hardcoded_colours( string $css ): array {
		preg_match_all( '/(?<![\w-])(?:#[a-f0-9]{3,8}\b|rgba?\s*\([^)]*\)|hsla?\s*\([^)]*\))/i', $css, $matches );
		$values = $matches[0];
		preg_match_all( '/(?:^|[;{])\s*(?:[\w-]*color|background|fill|stroke)\s*:\s*([^;{}]+)/i', $css, $declarations );
		foreach ( $declarations[1] as $value ) {
			$value = trim( $value );
			if ( preg_match( '/^[a-z]+$/i', $value ) && ! in_array( strtolower( $value ), array( 'inherit', 'initial', 'unset', 'revert', 'currentcolor', 'transparent', 'none' ), true ) ) { $values[] = $value; }
		}
		return array_values( array_unique( $values ) );
	}

	private static function pixels( string $css ): array {
		preg_match_all( '/(?<![\w.-])-?(?:\d*\.)?\d+px\b/i', $css, $matches );
		return array_values( array_unique( $matches[0] ) );
	}

	private static function inline_actionable( array $block, array $unmatched ): bool {
		$raw = self::inline_styles( self::own_html( $block ) );
		return 1 === count( $raw )
			&& $raw === $unmatched
			&& (bool) preg_match( '/^\s*<[^>]+\sstyle\s*=\s*(["\']).*?\1/is', self::own_html( $block ) );
	}

	private static function outer_custom_classes( array $block ): array {
		$html = self::own_html( $block );
		if ( ! preg_match( '/^\s*<[^>]+>/s', $html, $outer ) || ! preg_match( '/\sclass\s*=\s*(["\'])(.*?)\1/is', $outer[0], $attribute ) ) { return array(); }
		$saved = preg_split( '/\s+/', trim( (string) ( $block['attrs']['className'] ?? '' ) ), -1, PREG_SPLIT_NO_EMPTY );
		$classes = preg_split( '/\s+/', trim( html_entity_decode( $attribute[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ), -1, PREG_SPLIT_NO_EMPTY );
		$custom = array();
		foreach ( $classes as $class ) {
			if ( in_array( $class, $saved, true ) || preg_match( '/^(?:wp-|has-|is-|size-|align(?:left|right|center|wide|full|none)$|items-justified-|are-vertically-aligned-)/', $class ) ) { continue; }
			$custom[] = $class;
		}
		return array_values( array_unique( $custom ) );
	}

	private static function finding_detail( array $block, string $type ): string {
		if ( 'classes' === $type ) { return implode( ' ', self::outer_custom_classes( $block ) ); }
		$inline = self::block_inline_styles( $block );
		if ( 'inline' === $type || 'manual' === $type ) {
			if ( ! $inline || ( 'inline' === $type ) !== self::inline_actionable( $block, $inline ) ) { return ''; }
			return implode( ' | ', $inline );
		}
		if ( $inline ) { return ''; }
		$css = $block['attrs']['style']['css'] ?? '';
		if ( ! is_string( $css ) ) { return ''; }
		$values = 'colours' === $type ? self::hardcoded_colours( $css ) : self::pixels( $css );
		return implode( ', ', $values );
	}

	private static function walk( array $blocks, string $prefix, string $type, callable $found, int &$block_count ): void {
		$blocks = self::editor_blocks( $blocks );
		foreach ( $blocks as $index => $block ) {
			$path = $prefix === '' ? (string) $index : $prefix . '/' . $index;
			++$block_count;
			$name = $block['blockName'] ?: 'core/freeform';
			$detail = self::finding_detail( $block, $type );
			if ( '' !== $detail ) { $found( $path, $name, $detail ); }
			if ( ! empty( $block['innerBlocks'] ) ) { self::walk( $block['innerBlocks'], $path, $type, $found, $block_count ); }
		}
	}

	private static function path_block( array $blocks, array $indices ): ?array {
		$index = array_shift( $indices );
		if ( ! isset( $blocks[ $index ] ) ) { return null; }
		return $indices ? self::path_block( $blocks[ $index ]['innerBlocks'], $indices ) : $blocks[ $index ];
	}

	public static function inline_action(): void {
		if ( ! self::can_manage() || ! check_ajax_referer( 'asaba_editor', 'nonce', false ) ) { wp_send_json_error( array( 'message' => 'Not authorised.' ), 403 ); }
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
		$expected = isset( $_POST['content_hash'] ) ? sanitize_text_field( wp_unslash( $_POST['content_hash'] ) ) : '';
		if ( 'copy' === $mode ) { wp_send_json_error( array( 'message' => 'Reload the editor. Copy now uses the native block editor and does not delete inline style.' ), 409 ); }
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) || 'delete' !== $mode || ! preg_match( '/^\d+(?:\/\d+)*$/', $path ) ) { wp_send_json_error( array( 'message' => 'Invalid block action.' ), 400 ); }
		$post = get_post( $post_id );
		if ( ! $post || 'page' !== $post->post_type || hash( 'sha256', $post->post_content ) !== $expected ) { wp_send_json_error( array( 'message' => 'The page changed. Reload it before using this action.' ), 409 ); }
		$blocks = self::editor_blocks( parse_blocks( $post->post_content ) );
		$indices = array_map( 'intval', explode( '/', $path ) );
		$block = self::path_block( $blocks, $indices );
		if ( ! $block ) { wp_send_json_error( array( 'message' => 'Block no longer exists.' ), 404 ); }
		$styles = self::block_inline_styles( $block );
		if ( ! $styles ) { wp_send_json_error( array( 'message' => 'No inline style remains on this block.' ), 409 ); }
		if ( count( $styles ) !== 1 ) { wp_send_json_error( array( 'message' => 'This block has multiple styled elements. Edit this block manually so each element keeps its own CSS.' ), 409 ); }
		if ( $styles !== self::inline_styles( self::own_html( $block ) ) ) { wp_send_json_error( array( 'message' => 'This HTML style also contains a native block setting. Edit the unmatched CSS manually to preserve that setting.' ), 409 ); }
		$changed = false;
		foreach ( $block['innerContent'] as &$part ) {
			if ( ! is_string( $part ) || ! preg_match( '/^\s*<[^>]+>/s', $part, $root ) || ! preg_match( '/\sstyle\s*=\s*(["\']).*?\1/is', $root[0] ) ) { continue; }
			$part = preg_replace_callback( '/^([\s]*<[^>]+>)/s', static function ( $match ) {
				return preg_replace( '/\sstyle\s*=\s*(["\']).*?\1/is', '', $match[1], 1 );
			}, $part, 1 );
			$changed = true;
			break;
		}
		unset( $part );
		if ( ! $changed ) { wp_send_json_error( array( 'message' => 'The inline style is inside this block, not on its outer element. Edit it manually to preserve its scope.' ), 409 ); }
		$block['innerHTML'] = implode( '', array_filter( $block['innerContent'], 'is_string' ) );
		wp_send_json_success( array( 'blockContent' => serialize_blocks( array( $block ) ) ) );
	}

	public static function class_action(): void {
		if ( ! self::can_manage() || ! check_ajax_referer( 'asaba_editor', 'nonce', false ) ) { wp_send_json_error( array( 'message' => 'Not authorised.' ), 403 ); }
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$expected = isset( $_POST['content_hash'] ) ? sanitize_text_field( wp_unslash( $_POST['content_hash'] ) ) : '';
		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) || ! preg_match( '/^\d+(?:\/\d+)*$/', $path ) ) { wp_send_json_error( array( 'message' => 'Invalid block action.' ), 400 ); }
		$post = get_post( $post_id );
		if ( ! $post || 'page' !== $post->post_type || hash( 'sha256', $post->post_content ) !== $expected ) { wp_send_json_error( array( 'message' => 'The page changed. Reload it before changing classes.' ), 409 ); }
		$blocks = self::editor_blocks( parse_blocks( $post->post_content ) );
		$block = self::path_block( $blocks, array_map( 'intval', explode( '/', $path ) ) );
		if ( ! $block ) { wp_send_json_error( array( 'message' => 'Block no longer exists.' ), 404 ); }
		$remove = self::outer_custom_classes( $block );
		if ( ! $remove ) { wp_send_json_error( array( 'message' => 'No unmatched outer classes remain.' ), 409 ); }
		$changed = false;
		foreach ( $block['innerContent'] as &$part ) {
			if ( ! is_string( $part ) || ! preg_match( '/^\s*<[^>]+>/s', $part ) ) { continue; }
			$part = preg_replace_callback( '/^(\s*<[^>]+>)/s', static function ( $outer ) use ( $remove, &$changed ) {
				return preg_replace_callback( '/\sclass\s*=\s*(["\'])(.*?)\1/is', static function ( $attribute ) use ( $remove, &$changed ) {
					$classes = preg_split( '/\s+/', trim( html_entity_decode( $attribute[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ), -1, PREG_SPLIT_NO_EMPTY );
					$remaining = array_values( array_diff( $classes, $remove ) );
					$changed = count( $remaining ) !== count( $classes );
					return $remaining ? ' class=' . $attribute[1] . esc_attr( implode( ' ', $remaining ) ) . $attribute[1] : '';
				}, $outer[1], 1 );
			}, $part, 1 );
			break;
		}
		unset( $part );
		if ( ! $changed ) { wp_send_json_error( array( 'message' => 'Could not isolate the outer classes.' ), 409 ); }
		$block['innerHTML'] = implode( '', array_filter( $block['innerContent'], 'is_string' ) );
		wp_send_json_success( array( 'blockContent' => serialize_blocks( array( $block ) ) ) );
	}
}
