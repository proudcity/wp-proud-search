<?php
/**
 * @author ProudCity
 */

use Proud\Core;

class ProudWordpressSearch extends ProudSearchPage {

  function __construct() {
    parent::__construct();
  }

  public function search_content() {

    // Add scripts
    $search_results = new Core\TeaserList(
      'search',
      'search',
      array(
        'posts_per_page' => 20,
      ),
      true,
      null,
      true
    );

    global $proudcore, $proudsearch;
    $term = empty( $_GET[ $proudsearch::_SEARCH_PARAM ] ) ? '' : sanitize_text_field( stripcslashes( $_GET[ $proudsearch::_SEARCH_PARAM ] ) );
    if ( '' !== $term ) {
      $count = $search_results->get_total_found_posts();
      $message = 0 === $count
        /* translators: %s: search term */
        ? sprintf( __( 'No results for “%s”', 'wp-proud-search' ), $term )
        /* translators: 1: number of results, 2: search term */
        : sprintf( _n( '%1$s result for “%2$s”', '%1$s results for “%2$s”', $count, 'wp-proud-search' ), number_format_i18n( $count ), $term );
      $proudcore->addJsSettings( [ 'proud_search' => [ 'global' => [ 'page_status' => $message ] ] ] );
    }

    ob_start();
    include apply_filters('proud_search_page_template', plugin_dir_path(__FILE__) . '../templates/search-page.php');
    $content = ob_get_contents();
    ob_clean();

    return $content;
  }
}
