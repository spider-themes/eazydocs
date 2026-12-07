<?php 
/**
 * Cannot access directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Control core classes for avoid errors
if( class_exists( 'CSF' ) ) {

  //
  // Set a unique slug-like ID
  $prefix = 'ezd_badge_settings';

  //
  // Create taxonomy options
  CSF::createTaxonomyOptions( $prefix, array(
    'taxonomy'  => 'doc_badge',
    'data_type' => 'serialize', // The type of the database save options. `serialize` or `unserialize`
  ) );

  //
  // Create a section
  CSF::createSection( $prefix, array(
    'fields' => array(

      array(
        'id'          => 'ezd-badge-color',
        'type'        => 'color',
        'title'       => esc_html__( 'Badge Text Color', 'eazydocs' ),
      ),

      array(
        'id'          => 'ezd-badge-bg',
        'type'        => 'color',
        'title'       => esc_html__( 'Badge Background Color', 'eazydocs' ),
      ),

      array(
        'id'          => 'ezd-badge-visibility',
        'type'        => 'switcher',
        'title'       => esc_html__( 'Show Badge', 'eazydocs' ),
        'subtitle'    => esc_html__( 'Show or hide this badge on the frontend.', 'eazydocs' ),
        'text_on'     => esc_html__( 'Show', 'eazydocs' ),
        'text_off'    => esc_html__( 'Hide', 'eazydocs' ),
        'text_width'  => 72,
        'default'     => true,
      ),

    )
  ) );

}
 