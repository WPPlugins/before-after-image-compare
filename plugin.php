<?php
/**
 * Plugin Name: Before After Image Comparison
 * Description: Compare and filter between two images
 * Version: 1.0.1
 * Author: bPlugins LLC
 * Author URI: http://bplugins.com
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.txt
 * Text Domain: image-compare
 */

// ABS PATH
if ( !defined( 'ABSPATH' ) ) { exit; }

// Constant
define( 'ICB_PLUGIN_VERSION', 'localhost' === $_SERVER['HTTP_HOST'] ? time() : '1.0.1' );
define( 'ICB_ASSETS_DIR', plugin_dir_url( __FILE__ ) . 'assets/' );

// Generate Styles
class ICBStyleGenerator {
    public static $styles = [];
    public static function addStyle( $selector, $styles ){
        if( array_key_exists( $selector, self::$styles ) ){
           self::$styles[$selector] = wp_parse_args( self::$styles[$selector], $styles );
        }else { self::$styles[$selector] = $styles; }
    }
    public static function renderStyle(){
        $output = '';
        foreach( self::$styles as $selector => $style ){
            $new = '';
            foreach( $style as $property => $value ){
                if( $value == '' ){ $new .= $property; }else { $new .= " $property: $value;"; }
            }
            $output .= "$selector { $new }";
        }
        return $output;
    }
}

// Image Compare
class ICBImageCompare{
    protected static $_instance = null;

    function __construct(){
        add_action( 'init', [$this, 'onInit'] );
    }

    public static function instance(){
        if( self::$_instance === null ){
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    function onInit() {
        wp_register_style( 'icb-image-compare-editor-style', plugins_url( 'dist/editor.css', __FILE__ ), [ 'wp-edit-blocks' ], ICB_PLUGIN_VERSION ); // Backend Style
        wp_register_style( 'icb-image-compare-style', plugins_url( 'dist/style.css', __FILE__ ), [ 'wp-editor' ], ICB_PLUGIN_VERSION ); // Frontend Style

        register_block_type( __DIR__, [
            'editor_style'      => 'icb-image-compare-editor-style',
            'style'             => 'icb-image-compare-style',
            'render_callback'   => [$this, 'render']
        ] ); // Register Block
        
        wp_set_script_translations( 'icb-image-compare-editor-script', 'image-compare', plugin_dir_path( __FILE__ ) . 'languages' ); // Translate
    }

    function render( $attributes ){
        extract( $attributes );

        $imageCompareStyle = new ICBStyleGenerator(); // Generate Styles
        $imageCompareStyle::addStyle( "#icbImageCompare-$cId", array(
            'text-align' => $alignment
        ) );
        $imageCompareStyle::addStyle( "#icbImageCompare-$cId .icbImageCompare", array(
            'width' => $width,
            $border['styles'] ?? '' => ''
        ) );
        $imageCompareStyle::addStyle( "#icbImageCompare-$cId .icbImageCompare .overlay", array(
            $labelTypo['styles'] ?? 'font-size: 15px;' => '',
            $labelColors['styles'] ?? 'color: #fff; background: #00000080;' => '',
            'padding' => $labelPadding['styles'] ?? '10px 15px'
        ) );
        $imageCompareStyle::addStyle( "#icbImageCompare-$cId .icbImageCompare .caption", array(
            $capTypo['styles'] ?? 'font-size: 14px;' => '',
            $capColors['styles'] ?? 'color: #333; background: #f4f4f4;' => '',
            'padding' => $capPadding['styles'] ?? '10px 15px'
        ) );

        ob_start(); ?>
        <div class='wp-block-icb-image-compare <?php echo 'align' . esc_attr( $align ); ?>' id='icbImageCompare-<?php echo esc_attr( $cId ); ?>'>
            <style>
                @import url(<?php echo esc_url( $labelTypo['googleFontLink'] ?? '' ); ?>);
                @import url(<?php echo esc_url( $capTypo['googleFontLink'] ?? '' ); ?>);
                <?php echo wp_kses( $imageCompareStyle::renderStyle(), array() ); ?>
            </style>

            <div class='icbImageCompare'>
                <div class='comparison-slider'>
                    <?php echo $isLabel && $afterLabel ? "<div class='overlay afterLabel'>". wp_kses_post( $afterLabel ) ."</div>" : ''; ?>

                    <?php echo $afterImg['url'] ? "<img class='afterImg' src='". esc_url( $afterImg['url'] ) ."' alt='". esc_attr( $afterImg['alt'] ) ."' />" : ''; ?>

                    <div class='resize'>
                        <?php echo $isLabel && $afterLabel ? "<div class='overlay beforeLabel'>". wp_kses_post( $beforeLabel ) ."</div>" : ''; ?>

                        <?php echo $beforeImg['url'] ? "<img class='beforeImg' src='". esc_url( $beforeImg['url'] ) ."' alt='". esc_attr( $beforeImg['alt'] ) ."' />" : ''; ?>
                    </div>

                    <div class='divider'></div>
                </div>

                <?php echo $isCap && $cap ? "<div class='caption'>". wp_kses_post( $cap ) ."</div>" : ''; ?>
            </div>
        </div>

        <?php $imageCompareStyle::$styles = []; // Empty styles
        return ob_get_clean();
    } // Render
}
ICBImageCompare::instance();