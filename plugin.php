<?php
/**
 * Plugin Name: Before After Image Comparison
 * Description: Compare and filter between two images
 * Version: 1.0.0
 * Author: bPlugins LLC
 * Author URI: http://bplugins.com
 * License: GPLv3
 * License URI: https://www.gnu.org/licenses/gpl-3.0.txt
 * Text Domain: image-compare
 */

// ABS PATH
if ( !defined( 'ABSPATH' ) ) { exit; }

// Constant
define( 'ICB_PLUGIN_VERSION', 'localhost' === $_SERVER['HTTP_HOST'] ? time() : '1.0.0' );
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
        add_action( 'init', [$this, 'register'] );
    }

    public static function instance(){
        if( self::$_instance === null ){
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    function register() {
        wp_register_script( 'icb_editor_script', plugins_url( 'dist/editor.js', __FILE__ ), [ 'wp-blob', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-compose', 'wp-data', 'wp-element', 'wp-html-entities', 'wp-i18n', 'wp-rich-text' ], ICB_PLUGIN_VERSION, false ); // Backend Script
        wp_register_style( 'icb_editor_style', plugins_url( 'dist/editor.css', __FILE__ ), [ 'wp-edit-blocks' ], ICB_PLUGIN_VERSION ); // Backend Style
        wp_register_script( 'icb_script', plugins_url( 'dist/script.js', __FILE__ ), [ 'jquery' ], ICB_PLUGIN_VERSION, true ); // Frontend Script
        wp_register_style( 'icb_style', plugins_url( 'dist/style.css', __FILE__ ), [ 'wp-editor' ], ICB_PLUGIN_VERSION ); // Frontend Style

        register_block_type( 'icb/image-compare', [
            'editor_script' => 'icb_editor_script',
            'editor_style'  => 'icb_editor_style',
            'script'        => 'icb_script',
            'style'         => 'icb_style',
            'render_callback' => [$this, 'render']
        ] ); // Register Block
        
        wp_set_script_translations( 'icb_editor_script', 'image-compare', plugin_dir_path( __FILE__ ) . 'languages' ); // Translate
    }

    function render( $attributes ){
        extract( $attributes );
        $align = $align ?? '';
        $cId = $cId ?? '';
        $alignment = $alignment ?? 'center';
        $width = $width ?? '80%';
        $border = $border ?? array();
        $beforeImg = $beforeImg ?? array( 'id' => NULL, 'url' => '', 'alt' => '', 'title' => '' );
        $afterImg = $afterImg ?? array( 'id' => NULL, 'url' => '', 'alt' => '', 'title' => '' );
        $isSwap = $isSwap ?? false;
        $isLabel = $isLabel ?? true;
        $beforeLabel = $beforeLabel ?? '';
        $afterLabel = $afterLabel ?? '';
        $labelTypo = $labelTypo ?? array( 'fontSize' => 15 );
        $labelColors = $labelColors ?? array( 'color' => '#fff', 'bg' => '#00000080' );
        $labelPadding = $labelPadding ?? array( 'vertical' => '10px', 'horizontal' => '15px' );
        $isCap = $isCap ?? true;
        $cap = $cap ?? '';
        $capAlign = $capAlign ?? 'center';
        $capTypo = $capTypo ?? array( 'fontSize' => 14 );
        $capColors = $capColors ?? array( 'color' => '#333', 'bg' => '#f4f4f4' );
        $capPadding = $capPadding ?? array( 'vertical' => '10px', 'horizontal' => '15px' );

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