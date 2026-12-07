<?php
/**
 * /programmes/{type} – programmes of one type.
 *
 * @package UniPro
 */

get_header();
get_template_part( 'template-parts/programs-listing', null, array( 'type' => unipro_current_listing_type() ) );
get_footer();
