<?php
// Focused scanner checks without a WordPress installation.
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/includes/class-asaba-audit.php';

function block( string $name, array $attrs, string $html, array $children = array() ): array {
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
);

$method = new ReflectionMethod( ASABA_Audit::class, 'walk' );
$display = new ReflectionMethod( ASABA_Audit::class, 'display_path' );
if ( $display->invoke( null, '0/0/4/0' ) !== '1/1/5/1' || $display->invoke( null, '0/0/4/1' ) !== '1/1/5/2' ) {
	throw new Exception( 'Displayed paths must start at one.' );
}
$expected = array(
	'inline' => array( '0', '3', '5', '8', '10' ),
	'colours' => array( '0/0', '2' ),
	'pixels' => array( '0/0' ),
);
foreach ( $expected as $type => $paths ) {
	$actual = array();
	$details = array();
	$count = 0;
	$method->invokeArgs( null, array( $blocks, '', $type, static function ( $path, $name, $detail ) use ( &$actual, &$details ) { $actual[] = $path; $details[ $path ] = $detail; }, &$count ) );
	if ( $actual !== $paths || $count !== 12 ) {
		fwrite( STDERR, "$type: expected " . json_encode( $paths ) . ', got ' . json_encode( $actual ) . ", count $count\n" );
		exit( 1 );
	}
	if ( 'inline' === $type && ( $details['10'] ?? '' ) !== 'opacity:.5' ) { throw new Exception( 'Only unmatched Image CSS should be reported.' ); }
}
echo "Scanner paths, native-style exclusion, and Additional CSS triggers passed.\n";
