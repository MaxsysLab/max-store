<?php
/**
 * Template Name: Max Store Portal Canvas
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// Hide Admin Bar for Portal View
add_filter( 'show_admin_bar', '__return_false' );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title><?php wp_title('|', true, 'right'); ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <?php wp_head(); ?>
    
    <style>
        /* CRITICAL RESET */
        html, body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100%;
            height: 100%;
            background: #f3f4f6;
        }
        
        #max-store-full-canvas {
            display: flex;
            flex-direction: column;
            width: 100%;
            min-height: 100vh;
        }

        /* Hide WP bloat */
        #wpadminbar, header.site-header, footer.site-footer, .footer, .site-info { display: none !important; }
    </style>
</head>
<body <?php body_class(); ?>>
    <div id="max-store-full-canvas">
        <?php
        while ( have_posts() ) :
            the_post();
            the_content();
        endwhile;
        ?>
    </div>
    <?php wp_footer(); ?>
</body>
</html>