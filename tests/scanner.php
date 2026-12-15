<?php
// Focused scanner checks without a WordPress installation.
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/includes/class-asaba-audit.php';

class WP_Block_Type_Registry {
	public static function get_instance() { return new self(); }
	public function get_registered( $name ) {
		return 'core/spacer' === $name ? (object) array( 'attributes' => array( 'height' => array( 'type' => 'string', 'default' => '100px' ) ) ) : null;
	}
}

function block( ?string $name, array $attrs, string $html, array $children = array() ): array {
	return array( 'blockName' => $name, 'attrs' => $attrs, 'innerContent' => array( $html ), 'innerBlocks' => $children );
}

$blocks = array(
	block( 'core/group', array(), '<div style="color:#123456">Parent</div>', array(
		block( 'core/paragraph', array( 'style' => array( 'css' => 'color: #ffffff; margin: 8px;' ) ), '<p>Child</p>' ),
	) ),
	block( 'core/paragraph', array( 'style' => array( 'color' => array( 'text' => '#222222' ) ) ), '<p style="color:#222222">Native</p>' ),
	block( 'core/paragraph', array( 'style' => array( 'css' => 'color: blue; padding: 1rem;' ) ), '<p>Named</p>' ),
	block( 'core/group', array( 'style' => array( 'spacing' => array( 'padding' => '1rem' ) ) ), '<div style="padding:1rem"><span style="color:red">Child style</span></div>' ),
	block( 'core/cover', array( 'minHeight' => 120, 'minHeightUnit' => 'vh' ), '<div class="wp-block-cover" style="min-height:120vh">Cover</div>' ),
	block( 'core/cover', array( 'minHeight' => 120, 'minHeightUnit' => 'vh' ), '<div class="wp-block-cover" style="min-height:120vh;color:#abc">Mixed</div>' ),
	block( 'core/column', array( 'width' => '35%' ), '<div class="wp-block-column" style="flex-basis:35%">First column</div>' ),
	block( 'core/column', array( 'width' => '65%' ), '<div class="wp-block-column" style="flex-basis:65%">Second column</div>' ),
	block( 'core/column', array( 'width' => '35%' ), '<div class="wp-block-column" style="flex-basis:35%;color:#abc">Mixed column</div>' ),
	block( 'core/image', array( 'id' => 3040, 'aspectRatio' => '4/3', 'scale' => 'cover' ), '<figure class="wp-block-image"><img src="image.jpg" style="aspect-ratio:4/3;object-fit:cover"/></figure>' ),
	block( 'core/image', array( 'id' => 3040, 'aspectRatio' => '4/3', 'scale' => 'cover' ), '<figure class="wp-block-image"><img src="image.jpg" style="aspect-ratio:4/3;object-fit:cover;opacity:.5"/></figure>' ),
	block( 'core/spacer', array(), '<div style="height:100px" aria-hidden="true" class="wp-block-spacer"></div>' ),
	block( 'core/spacer', array(), '<div style="height:100px;color:red" aria-hidden="true" class="wp-block-spacer"></div>' ),
	block( 'core/cover', array( 'url' => 'https://example.test/image.jpg', 'minHeight' => 549, 'minHeightUnit' => 'px' ), '<div class="wp-block-cover" style="min-height:549px"><div class="wp-block-cover__image-background" style="background-position:50% 50%;background-image:url(https://example.test/image.jpg)"></div></div>' ),
	block( 'core/cover', array( 'url' => 'https://example.test/image.jpg', 'minHeight' => 549, 'minHeightUnit' => 'px' ), '<div class="wp-block-cover" style="min-height:549px"><div class="wp-block-cover__image-background" style="background-position:50% 50%;background-image:url(https://example.test/image.jpg);opacity:.4"></div></div>' ),
	block( 'core/spacer', array( 'height' => 'var:preset|spacing|50' ), '<div style="height:var(--wp--preset--spacing--50)" aria-hidden="true" class="wp-block-spacer"></div>' ),
	block( 'core/spacer', array( 'height' => 'var:preset|spacing|50' ), '<div style="height:var(--wp--preset--spacing--50);opacity:.5" aria-hidden="true" class="wp-block-spacer"></div>' ),
	block( 'core/image', array( 'width' => '100%', 'aspectRatio' => '3/2', 'scale' => 'cover' ), '<figure class="wp-block-image"><img src="image.jpg" style="aspect-ratio:3/2;object-fit:cover;width:100%;height:auto"/></figure>' ),
	block( 'core/image', array( 'width' => '100%', 'aspectRatio' => '3/2', 'scale' => 'cover' ), '<figure class="wp-block-image"><img src="image.jpg" style="aspect-ratio:3/2;object-fit:cover;width:100%;height:auto;opacity:.5"/></figure>' ),
	block( 'core/image', array( 'width' => '100%' ), '<figure class="wp-block-image" style="height:auto"><img src="image.jpg" style="width:100%;height:auto"/></figure>' ),
	block( 'core/group', array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => 'var:preset|spacing|30', 'bottom' => 'var:preset|spacing|30' ) ) ) ), '<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30)"></div>' ),
	block( 'core/group', array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => 'var:preset|spacing|30', 'bottom' => 'var:preset|spacing|30' ) ) ) ), '<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30);border:1px solid red"></div>' ),
	block( 'core/paragraph', array( 'fontSize' => 'small' ), '<p><span class="wp-rich-text-font-awesome-icon wp-font-awesome-icon"><svg data-icon="arrow-right" class="svg-inline--fa fa-arrow-right" style="font-size:1em"><path/></svg></span></p>' ),
	block( 'core/paragraph', array(), '<p><span class="wp-rich-text-font-awesome-icon wp-font-awesome-icon"><svg style="font-size:1em;stroke:red" class="svg-inline--fa fa-arrow-right" data-icon="arrow-right"><path/></svg></span></p>' ),
	block( 'core/paragraph', array(), '<p><svg style="font-size:1em"><path/></svg></p>' ),
	block( 'core/cover', array( 'focalPoint' => array( 'x' => 0.66, 'y' => 0.5 ), 'minHeight' => 40, 'minHeightUnit' => 'vh' ), '<div style="min-height:40vh"><img class="wp-block-cover__image-background" style="object-position:66% 50%" data-object-position="66% 50%"/></div>' ),
	block( 'core/cover', array( 'focalPoint' => array( 'x' => 0.66, 'y' => 0.5 ) ), '<div><img class="wp-block-cover__image-background" style="object-position:66% 50%;opacity:.5"/></div>' ),
	block( 'core/cover', array( 'focalPoint' => array( 'x' => 0.66, 'y' => 0.5 ) ), '<div><img class="wp-block-cover__image-background" style="object-position:70% 50%"/></div>' ),
	block( 'core/cover', array( 'focalPoint' => array( 'x' => 0.66, 'y' => 0.5 ) ), '<div class="wp-block-cover__image-background" style="background-position:66% 50%"></div>' ),
	block( 'core/group', array(), '<div class="wp-block-group handmade-card has-background">Card</div>' ),
	block( 'core/heading', array(), '<h1 class="wp-block-heading has-text-color">How we <mark class="has-inline-color custom-inner">Work</mark></h1>' ),
	block( 'core/group', array( 'className' => 'tracked' ), '<div class="wp-block-group tracked">Group</div>' ),
	block( 'core/group', array( 'className' => 'one' ), '<div class="wp-block-group one two">Group</div>' ),
	block( 'core/cover', array( 'align' => 'full', 'isDark' => false ), '<div class="wp-block-cover alignfull is-light">Cover</div>' ),
);

$method = new ReflectionMethod( ASABA_Audit::class, 'walk' );
$display = new ReflectionMethod( ASABA_Audit::class, 'display_path' );
$visible = new ReflectionMethod( ASABA_Audit::class, 'editor_blocks' );
$path_block = new ReflectionMethod( ASABA_Audit::class, 'path_block' );
// WordPress's PHP parser emits whitespace-only freeform blocks between saved blocks.
// The editor omits these, so report paths must count only visible blocks.
$spaced = array(
	block( null, array(), "\n\n" ),
	block( 'core/group', array(), '<div></div>', array(
		block( null, array(), "\n" ),
		block( 'core/image', array(), '<figure><img style="height:auto"/></figure>' ),
	) ),
	block( null, array(), "\n" ),
);
$normalized = $visible->invoke( null, $spaced );
if ( count( $normalized ) !== 1 || count( $normalized[0]['innerBlocks'] ) !== 1 || $path_block->invoke( null, $normalized, array( 0, 0 ) )['blockName'] !== 'core/image' ) {
	throw new Exception( 'Whitespace-only parser fragments must not change editor block paths.' );
}
$spaced_paths = array();
$spaced_count = 0;
$method->invokeArgs( null, array( $spaced, '', 'manual', static function ( $path ) use ( &$spaced_paths ) { $spaced_paths[] = $path; }, &$spaced_count ) );
if ( $spaced_paths !== array( '0/0' ) || $spaced_count !== 2 ) {
	throw new Exception( 'The scanner must use editor-visible positions at every depth.' );
}
if ( $display->invoke( null, '0/0/4/0' ) !== '1/1/5/1' || $display->invoke( null, '0/0/4/1' ) !== '1/1/5/2' ) {
	throw new Exception( 'Displayed paths must start at one.' );
}
$expected = array(
	'inline' => array( '0' ),
	'manual' => array( '3', '5', '8', '10', '12', '14', '16', '18', '19', '21', '23', '24', '26', '27' ),
	'classes' => array( '29', '32' ),
	'colours' => array( '0/0', '2' ),
	'pixels' => array( '0/0' ),
);
foreach ( $expected as $type => $paths ) {
	$actual = array();
	$details = array();
	$count = 0;
	$method->invokeArgs( null, array( $blocks, '', $type, static function ( $path, $name, $detail ) use ( &$actual, &$details ) { $actual[] = $path; $details[ $path ] = $detail; }, &$count ) );
	if ( $actual !== $paths || $count !== 35 ) {
		fwrite( STDERR, "$type: expected " . json_encode( $paths ) . ', got ' . json_encode( $actual ) . ', details ' . json_encode( $details ) . ", count $count\n" );
		exit( 1 );
	}
	if ( 'manual' === $type && ( $details['10'] ?? '' ) !== 'opacity:.5' ) { throw new Exception( 'Only unmatched Image CSS should be reported for manual review.' ); }
	if ( 'manual' === $type && ( $details['12'] ?? '' ) !== 'color:red' ) { throw new Exception( 'Spacer default height should be excluded.' ); }
	if ( 'manual' === $type && ( $details['14'] ?? '' ) !== 'opacity:.4' ) { throw new Exception( 'Cover image and default position should be excluded.' ); }
	if ( 'manual' === $type && ( $details['16'] ?? '' ) !== 'opacity:.5' ) { throw new Exception( 'The Spacer preset height should be treated as a native value, including in mixed styles.' ); }
	if ( 'manual' === $type && ( $details['18'] ?? '' ) !== 'opacity:.5' ) { throw new Exception( 'WordPress Image height:auto should be excluded without hiding custom image CSS.' ); }
	if ( 'manual' === $type && ( $details['19'] ?? '' ) !== 'height:auto' ) { throw new Exception( 'Only the Image element gets the native height:auto exception.' ); }
	if ( 'manual' === $type && ( $details['21'] ?? '' ) !== 'border:1px solid red' ) { throw new Exception( 'Native Group preset padding must be excluded without hiding custom CSS.' ); }
	if ( 'manual' === $type && ( $details['23'] ?? '' ) !== 'stroke:red' ) { throw new Exception( 'Font Awesome SVG sizing must be excluded without hiding custom icon CSS.' ); }
	if ( 'manual' === $type && ( $details['24'] ?? '' ) !== 'font-size:1em' ) { throw new Exception( 'Other SVG inline styles must remain visible.' ); }
	if ( 'manual' === $type && ( $details['26'] ?? '' ) !== 'opacity:.5' ) { throw new Exception( 'Cover focal position should be native without hiding separate CSS.' ); }
	if ( 'manual' === $type && ( $details['27'] ?? '' ) !== 'object-position:70% 50%' ) { throw new Exception( 'A position differing from the Cover focal point must be reported.' ); }
	if ( 'classes' === $type && ( $details['29'] ?? '' ) !== 'handmade-card' ) { throw new Exception( 'Only untracked outer custom classes should be reported.' ); }
	if ( 'classes' === $type && ( $details['32'] ?? '' ) !== 'two' ) { throw new Exception( 'Existing Advanced classes should be excluded.' ); }
}
echo "Scanner paths, native-style exclusion, and Additional CSS triggers passed.\n";
