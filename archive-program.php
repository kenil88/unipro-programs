<?php
/**
 * /programmes – all programmes grouped by type.
 *
 * @package UniPro
 */

get_header();
get_template_part( 'template-parts/programs-listing', null, array( 'type' => 'all' ) );
get_footer();
