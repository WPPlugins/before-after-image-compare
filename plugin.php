<?php
/**
 * Plugin Name: Before After Image Comparison - Block
 * Description: Compare and filter between two images
 * Version: 1.0.7
 * Author: bPlugins LLC
 * Author URI: http://bplugins.com
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.txt
 * Text Domain: image-compare
 */

// ABS PATH
if ( !defined( 'ABSPATH' ) ) { exit; }

// Constant
define( 'ICB_PLUGIN_VERSION', isset($_SERVER['HTTP_HOST']) && 'localhost' === $_SERVER['HTTP_HOST'] ? time() : '1.0.7' );
define( 'ICB_ASSETS_DIR', plugin_dir_url( __FILE__ ) . 'assets/' );

// Image Compare
class ICBImageCompare{
	function __construct(){
		add_action( 'init', [$this, 'onInit'] );
		add_action( 'enqueue_block_assets', [$this, 'enqueueBlockAssets'] );
	}

	function has_reusable_block( $block_name ){
		$id = (!$id) ? get_the_ID() : $id;
		if( $id ){
			if ( has_block( 'block', $id ) ){
				// Check reusable blocks
				$content = get_post_field( 'post_content', $id );
				$blocks = parse_blocks( $content );
	
				if ( !is_array( $blocks ) || empty( $blocks ) ) {
					return false;
				}
	
				foreach ( $blocks as $block ) {
					if ( $block['blockName'] === 'core/block' && ! empty( $block['attrs']['ref'] ) ) {
						if( has_block( $block_name, $block['attrs']['ref'] ) ){
						   return true;
						}
					}
				}
			}
		}
		return false;
	}

	function enqueueBlockAssets(){
		if ( is_admin() || $this->has_reusable_block( 'icb/image-compare' ) || has_block( 'icb/image-compare', get_the_ID() ) ) {
			wp_register_style( 'icb-image-compare-style', plugins_url( 'dist/style.css', __FILE__ ), [ 'wp-editor' ], ICB_PLUGIN_VERSION ); // Frontend Style
		}

		if( !is_admin() && !$this->has_reusable_block( 'icb/image-compare' ) || has_block( 'icb/image-compare', get_the_ID() ) ){
			wp_dequeue_script('icb-image-compare-script');
		}
	}

	function onInit() {
		wp_register_style( 'icb-image-compare-editor-style', plugins_url( 'dist/editor.css', __FILE__ ), [ 'wp-edit-blocks' ], ICB_PLUGIN_VERSION ); // Backend Style

		register_block_type( __DIR__, [
			'editor_style'		=> 'icb-image-compare-editor-style',
			'style'				=> 'icb-image-compare-style',
			'render_callback'	=> [$this, 'render']
		] ); // Register Block
		
		wp_set_script_translations( 'icb-image-compare-editor-script', 'image-compare', plugin_dir_path( __FILE__ ) . 'languages' ); // Translate
	}

	function render( $attributes ){
		extract( $attributes );

		ob_start(); ?>
		<div class='wp-block-icb-image-compare <?php echo 'align' . esc_attr( $align ); ?>' id='icbImageCompare-<?php echo esc_attr( $cId ); ?>' data-attributes='<?php echo esc_attr( wp_json_encode( $attributes ) ); ?>'></div>

		<?php return ob_get_clean();
	} // Render
}
new ICBImageCompare;