<?php
define( 'ABSPATH', __DIR__ . '/' );
define( 'ASABA_FILE', __FILE__ );
require dirname( __DIR__ ) . '/includes/class-asaba-audit.php';

class WP_Block_Type_Registry {
	public static function get_instance() { return new self(); }
	public function get_registered( $name ) {
		return 'core/spacer' === $name ? (object) array( 'attributes' => array( 'height' => array( 'type' => 'string', 'default' => '100px' ) ) ) : null;
	}
}

class Result extends Exception { public $data; public $status; public function __construct( $data, $status ) { $this->data = $data; $this->status = $status; } }
function current_user_can() { return true; }
function check_ajax_referer() { return true; }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_text_field( $value ) { return $value; }
function sanitize_key( $value ) { return $value; }
function wp_unslash( $value ) { return $value; }
function wp_send_json_error( $data, $status = 400 ) { throw new Result( $data, $status ); }
function wp_send_json_success( $data ) { throw new Result( $data, 200 ); }
function get_post( $id ) { return (object) array( 'ID' => $id, 'post_type' => 'page', 'post_content' => 'source' ); }
function parse_blocks() { return $GLOBALS['fixture']; }
function serialize_blocks( $blocks ) { $GLOBALS['result_blocks'] = $blocks; return 'serialized'; }
function wp_slash( $value ) { return $value; }
function wp_update_post() { return 7; }
function is_wp_error() { return false; }

function run_action( $mode, $block ) {
	$GLOBALS['fixture'] = array( $block );
	$_POST = array( 'post_id' => '7', 'path' => '0', 'mode' => $mode, 'content_hash' => hash( 'sha256', 'source' ) );
	try { ASABA_Audit::inline_action(); }
	catch ( Result $result ) { return $result; }
	throw new Exception( 'No AJAX result' );
}

$block = array( 'blockName' => 'core/group', 'attrs' => array(), 'innerContent' => array( '<div class="wp-block-group" style="padding: 1rem; color: #123456">Example</div>' ), 'innerBlocks' => array() );
$result = run_action( 'copy', $block );
$saved = $GLOBALS['result_blocks'][0];
if ( $result->status !== 200 || $saved['attrs']['style']['css'] !== 'padding: 1rem; color: #123456' || strpos( $saved['innerContent'][0], 'style=' ) !== false || strpos( $saved['innerContent'][0], 'has-custom-css' ) === false ) { throw new Exception( 'Copy did not move root style to Additional CSS.' ); }

$result = run_action( 'delete', $block );
$saved = $GLOBALS['result_blocks'][0];
if ( $result->status !== 200 || isset( $saved['attrs']['style']['css'] ) || strpos( $saved['innerContent'][0], 'style=' ) !== false ) { throw new Exception( 'Delete did not remove root style.' ); }

$nested = $block;
$nested['innerContent'] = array( '<div class="wp-block-group"><span style="color:red">Example</span></div>' );
$result = run_action( 'copy', $nested );
if ( $result->status !== 409 ) { throw new Exception( 'Nested element should require manual edit.' ); }

$native = $block;
$native['attrs']['style'] = array( 'spacing' => array( 'padding' => '1rem' ) );
$result = run_action( 'copy', $native );
if ( $result->status !== 409 ) { throw new Exception( 'Native style should require native controls.' ); }

$cover = $block;
$cover['attrs'] = array( 'minHeight' => 120, 'minHeightUnit' => 'vh' );
$cover['innerContent'] = array( '<div class="wp-block-cover" style="min-height:120vh">Cover</div>' );
$result = run_action( 'copy', $cover );
if ( $result->status !== 409 ) { throw new Exception( 'Native minimum height must not be copied.' ); }

$column = $block;
$column['blockName'] = 'core/column';
$column['attrs'] = array( 'width' => '35%' );
$column['innerContent'] = array( '<div class="wp-block-column" style="flex-basis:35%">Column</div>' );
$result = run_action( 'copy', $column );
if ( $result->status !== 409 ) { throw new Exception( 'Native column width must not be copied.' ); }

$mixed = $column;
$mixed['innerContent'] = array( '<div class="wp-block-column" style="flex-basis:35%;color:#abc">Column</div>' );
$result = run_action( 'copy', $mixed );
if ( $result->status !== 409 ) { throw new Exception( 'Mixed native and authored declarations must not be copied together.' ); }

$spacer = $block;
$spacer['blockName'] = 'core/spacer';
$spacer['innerContent'] = array( '<div class="wp-block-spacer" style="height:100px"></div>' );
$result = run_action( 'copy', $spacer );
if ( $result->status !== 409 ) { throw new Exception( 'Default Spacer height must not be copied.' ); }

echo "Copy, delete, nested-scope, and native-control checks passed.\n";
