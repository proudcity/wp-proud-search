<?php
/**
 * @author ProudCity
 */

use Proud\Core;

class SearchBox extends Core\ProudWidget {

  /**
   * Make a value safe for an attribute inside the AngularJS root.
   *
   * AngularJS 1.6 evaluates {{ }} in attribute values, including ones the
   * browser decodes from entities (&#123;&#123;), so esc_attr() is not enough.
   * Order matters: decode entities, strip every brace, then encode with
   * double_encode on so what is left can't reform an entity or a marker.
   */
  public static function attr_safe( $value ) {
    $value = html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    $value = str_replace( [ '{', '}' ], '', $value );
    return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8', true );
  }

  function __construct() {
    parent::__construct(
      'proud_search_box', // Base ID
      __( 'Search Box', 'wp-proud-search' ), // Name
      array( 'description' => __( 'Autocomplete search', 'wp-proud-search' ), ) // Args
    );
  }

  function initialize() {
    $this->settings = [
      'placeholder' => [
        '#title' => 'Placeholder text',
        '#type' => 'text',
        '#default_value' => 'How can we help you?',
        '#description' => 'What should the search box display',
        '#to_js_settings' => false
      ]
    ];
  }

  public function enqueueFrontend() {
    $path = plugins_url('../includes/js/',__FILE__);
    // wp_enqueue_script( 'typewatch', $path . 'jquery.typewatch.js', [ 'jquery' ], false, true );
    wp_enqueue_script( 'wp-proud-search', $path . 'wp-proud-search.js', [ 'proud-actions-app' ], filemtime( plugin_dir_path( __FILE__ ) . '../includes/js/wp-proud-search.js' ), true );
    wp_localize_script( 'wp-proud-search', 'proudSearchI18n', [
      /* translators: %s: search term */
      'none'  => __( 'No suggestions for “%s”', 'wp-proud-search' ),
      /* translators: 1: number of suggestions (one), 2: search term */
      'one'   => __( '%1$s suggestion for “%2$s”', 'wp-proud-search' ),
      /* translators: 1: number of suggestions, 2: search term */
      'other' => __( '%1$s suggestions for “%2$s”', 'wp-proud-search' ),
    ] );
    // wp_register_style( 'wp-proud-search', $path . '../css/wpss-search-suggest.css', [] );
  }

  /**
   * Front-end display of widget.
   *
   * @see WP_Widget::widget()
   *
   * @param array $args     Widget arguments.
   * @param array $instance Saved values from database.
   */
  public function printWidget( $args, $instance ) {

    // We are rendering
    $GLOBALS['proud_search_box_rendered'] = true;

    global $proudsearch;
    $get_page_info = $proudsearch::get_search_page();
    $url = get_permalink( $get_page_info->ID );
    // Filter the search page url. Used for multi-language search forms.
    $url = apply_filters( 'proud_filter_search_page_url', $url, $get_page_info->ID );
    // Get active search. Not a string (e.g. ?term[]=x) is treated as empty.
    $term  = isset( $_GET[$proudsearch::_SEARCH_PARAM] ) && is_string( $_GET[$proudsearch::_SEARCH_PARAM] ) ? stripcslashes( $_GET[$proudsearch::_SEARCH_PARAM] ) : '';
    $query = self::attr_safe( $term );
    $placeholder = self::attr_safe( isset( $instance['placeholder'] ) && is_string( $instance['placeholder'] ) ? $instance['placeholder'] : '' );

    ?>
    <form method="post" class="form-inline get-started search-form align-left" id="wrapper-search" style="margin-top:30px" action="" autocomplete="off">
      <?php wp_nonce_field($proudsearch::_SEARCH_NONCE); ?>
      <div ng-controller="searchBoxController" class="input-group">
        <label for="proud-search-input" class="sr-only">Search Site</label>
        <input 
          id="proud-search-input" class="form-control input-lg" type="text"
          ng-model="term" ng-model-options='{ debounce: 250 }' ng-change='searchSubmit()'
          placeholder="<?php echo $placeholder; ?>" 
          name="<?php print 'search_' . $proudsearch::_SEARCH_PARAM; ?>" 
          value="<?php echo $query; ?>"
          autocomplete="off"
        >
        <span class="input-group-btn">
          <button type="submit" value="Go" class="btn btn-primary btn-lg" id="proud-search-submit"><i aria-hidden="true" class="fa fa-search"></i><span class="sr-only">Search</span></button>
        </span>
      </div>
      <div class="search-autosuggest-wrap">
        <results-wrap show-additional="true"></results-wrap>
      </div>
      <div id="proud-search-status" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>
    </form>
    <?php
  }
}

// register Foo_Widget widget
// -----------------------------
function register_search_box_widget() {
  register_widget( 'SearchBox' );
}
add_action( 'widgets_init', 'register_search_box_widget' );