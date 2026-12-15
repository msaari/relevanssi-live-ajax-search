<?php
/**
 * The Relevanssi_Live_Search_Client class.
 *
 * @package Relevanssi Live Ajax Search
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-relevanssi-live-search-template.php';

/**
 * Class Relevanssi_Live_Search_Client
 *
 * The Relevanssi Live Ajax Search client that performs searches
 *
 * @since 1.0
 */
class Relevanssi_Live_Search_Client extends Relevanssi_Live_Search {

	/**
	 * Equivalent of __construct() - implement our hooks
	 *
	 * @since 1.0
	 *
	 * @uses add_action() to utilize WordPress Ajax functionality
	 */
	public function setup() {
		add_action( 'wp_ajax_relevanssi_live_search', array( $this, 'search' ) );
		add_action( 'wp_ajax_nopriv_relevanssi_live_search', array( $this, 'search' ) );

		/**
		 * Filters whether to enable the AJAX messages template.
		 *
		 * If enabled, the messages template will be loaded live via AJAX. If
		 * disabled, the messages template will be loaded via JS localize
		 * script mechanism.
		 *
		 * @param bool $enable_ajax_messages Whether to enable the AJAX messages
		 * template.
		 */
		if ( apply_filters( 'relevanssi_live_ajax_search_ajax_messages', false ) ) {
			add_action( 'wp_ajax_relevanssi_live_search_messages', array( $this, 'get_ajax_messages_template' ) );
			add_action( 'wp_ajax_nopriv_relevanssi_live_search_messages', array( $this, 'get_ajax_messages_template' ) );
		}

		if ( ! function_exists( 'relevanssi_search' ) ) {
			add_filter( 'relevanssi_live_search_query_args', array( $this, 'clean_up_args' ) );
		}
	}

	/**
	 * Get the messages template.
	 */
	public function get_ajax_messages_template() {
		$messages_template = new Relevanssi_Live_Search_Template();
		$template_file     = $messages_template->get_template_part( 'search-results', 'messages', false, 'messages' );

		ob_start();
		include $template_file;
		$content = ob_get_clean();
		wp_send_json( $content );
	}

	/**
	 * Get the messages template as a string.
	 */
	public function get_ajax_message_template_string() {
		$messages_template = new Relevanssi_Live_Search_Template();
		$template_file     = $messages_template->get_template_part( 'search-results', 'messages', false, 'messages' );

		ob_start();
		include $template_file;
		$content = ob_get_clean();
		return $content;
	}

	/**
	 * Perform a search
	 *
	 * @since 1.0
	 *
	 * @uses sanitize_text_field() to sanitize input
	 * @uses relevanssi_Live_Search_Client::get_posts_per_page() to retrieve the number of results to return
	 */
	public function search() {
		if ( ! isset( $_REQUEST['rlvquery'] ) || empty( $_REQUEST['rlvquery'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_die();
		}

		$query = sanitize_text_field( stripslashes( $_REQUEST['rlvquery'] ) ); // phpcs:ignore WordPress.Security.NonceVerification

		$args = $_REQUEST; // phpcs:ignore WordPress.Security.NonceVerification

		$search_args      = array();
		$search_args['s'] = $query;

		$search_args['posts_per_page'] = isset( $args['posts_per_page'] )
			? intval( $args['posts_per_page'] )
			: $this->get_posts_per_page();

		$default_allowlist = get_option( 'relevanssi_live_ajax_default_allowlist', '' );
		if ( empty( $default_allowlist ) ) {
			$default_allowlist = $this->populate_default_allowlist();
		} else {
			$default_allowlist = explode( ',', $default_allowlist );
		}

		$meta_field_allowlist = apply_filters( 'relevanssi_live_search_meta_field_allowlist', $default_allowlist );
		if ( isset( $args['customfield_key'] ) ) {
			if ( in_array( $args['customfield_key'], $meta_field_allowlist, true ) ) {
				$search_args['customfield_key'] = $args['customfield_key'];
				if ( isset( $args['customfield_value'] ) ) {
					$search_args['customfield_value'] = $args['customfield_value'];
				}
				if ( isset( $args['customfield_compare'] ) ) {
					$search_args['customfield_compare'] = $args['customfield_compare'];
				}
			}
		}
		if ( isset( $args['meta_key'] ) ) {
			if ( in_array( $args['meta_key'], $meta_field_allowlist, true ) ) {
				$search_args['meta_key'] = $args['meta_key'];
				if ( isset( $args['meta_value'] ) ) {
					$search_args['meta_value'] = $args['meta_value'];
				}
				if ( isset( $args['meta_compare'] ) ) {
					$search_args['meta_compare'] = $args['meta_compare'];
				}
			}
		}

		$passed_args = array(
			'author'              => 'int',
			'author_name'         => 'string',
			'author__in'          => 'array_int',
			'author__not_in'      => 'array_int',
			'cat'                 => 'int',
			'cats'                => 'int',
			'category_name'       => 'string',
			'category__and'       => 'array_int',
			'category__in'        => 'array_int',
			'category__not_in'    => 'array_int',
			'tag'                 => 'string',
			'tags'                => 'string',
			'tag_id'              => 'int',
			'tag__and'            => 'array_int',
			'tag__in'             => 'array_int',
			'tag__not_in'         => 'array_int',
			'tag_slug__and'       => 'array_string',
			'tag_slug__in'        => 'array_string',
			's'                   => 'string',
			'post_parent'         => 'int',
			'post_parent__in'     => 'array_int',
			'post_parent__not_in' => 'array_int',
			'post_type'           => 'string|array',
			'post_types'          => 'string|array',
			'post_status'         => 'string|array',
			'order'               => 'string|array',
			'orderby'             => 'string|array',
			'year'                => 'int',
			'monthnum'            => 'int',
			'w'                   => 'int',
			'day'                 => 'int',
			'hour'                => 'int',
			'minute'              => 'int',
			'second'              => 'int',
			'm'                   => 'int',
			'operator'            => 'string',
		);

		foreach ( $passed_args as $arg => $type ) {
			if ( isset( $args[ $arg ] ) ) {
				$value = $args[ $arg ];
				if ( 'int' === $type ) {
					$value = intval( $value );
				} elseif ( 'array_int' === $type ) {
					$value = array_map( 'intval', $value );
				}
				$search_args[ $arg ] = $value;
			}
		}

		/**
		 * Filters the search arguments.
		 *
		 * The arguments are later passed to query_posts(), so whatever works
		 * there is fine here.
		 *
		 * @param array $search_args The search arguments.
		 * @param array $args        The original request arguments.
		 */
		$search_args = apply_filters( 'relevanssi_live_search_query_args', $search_args, $args );

		$this->show_results( $search_args );

		wp_die();
	}

	/**
	 * Fire the results query and trigger the template loader
	 *
	 * @since 1.0
	 *
	 * @param array $args WP_Query arguments array.
	 *
	 * @uses query_posts() to prep the WordPress environment in it's entirety
	 * for the template loader
	 * @uses sanitize_text_field() to sanitize input
	 * @uses Relevanssi_Live_Search_Template
	 * @uses Relevanssi_Live_Search_Template::get_template_part() to load the
	 * proper results template
	 */
	public function show_results( $args = array() ) {
		$args['relevanssi'] = true;

		/**
		 * Controls the query mode.
		 *
		 * The default value is 'query_posts', using the original query_posts()
		 * method of fetching the results. Any other value will use the new
		 * and safer method of fetching the results with new WP_Query().
		 *
		 * @param string $mode The query mode, default 'query_posts'.
		 */
		$mode = apply_filters( 'relevanssi_live_search_mode', 'query_posts' );

		if ( 'query_posts' === $mode ) {
			// We're using query_posts() here because we want to prep the entire
			// environment for our template loader, allowing the developer to
			// utilize everything they normally would in a theme template (and
			// reducing support requests).
			query_posts( $args ); // phpcs:ignore WordPress.WP.DiscouragedFunctions
			$template = 'search-results';
		} else {
			global $relevanssi_query;
			$relevanssi_query = new WP_Query( $args );
			$template         = 'search-results-query';
		}

		do_action( 'relevanssi_live_search_alter_results', $args );

		// Output the results using the results template.
		$results = new Relevanssi_Live_Search_Template();

		/**
		 * Filters the template function to use for displaying the results.
		 *
		 * The default is an empty string, which will use the default template
		 * function. If a function is specified and exists, it will be used
		 * instead.
		 *
		 * @param string $template_function The template function to use for
		 * displaying the results.
		 *
		 * @return string The template function to use for displaying the
		 * results.
		 */
		$template_function = apply_filters(
			'relevanssi_live_search_template_function',
			''
		);
		if ( function_exists( $template_function ) ) {
			call_user_func( $template_function, $mode );
		} else {
			$results->get_template_part( $template );
		}
	}

	/**
	 * Retrieve the number of items to display
	 *
	 * @since 1.0
	 *
	 * @uses apply_filters to ensure the posts per page can be filterable via
	 * relevanssi_live_search_posts_per_page.
	 * @uses absint()
	 *
	 * @return int $per_page the number of items to display.
	 */
	public function get_posts_per_page(): int {
		// The default is 7 posts, but that can be filtered.
		$per_page = absint( apply_filters( 'relevanssi_live_search_posts_per_page', 7 ) );

		return $per_page;
	}

	/**
	 * Control the search parameters if Relevanssi is not active.
	 *
	 * @param array $args The search arguments.
	 *
	 * @return array $args The cleaned up search arguments.
	 */
	public function clean_up_args( $args ): array {
		$args['post_status']    = 'publish';
		$args['posts_per_page'] = $this->get_posts_per_page();

		if ( isset( $args['post_type'] ) ) {
			// Only allow public post types.
			$allowed_post_types = get_post_types(
				array(
					'public' => true,
				)
			);
			$post_types         = explode( ',', $args['post_type'] );
			$ok_post_types      = array_filter(
				$post_types,
				function ( $value ) use ( $allowed_post_types ) {
					return in_array( $value, $allowed_post_types, true );
				}
			);
			$args['post_type']  = $ok_post_types;
		}

		if ( isset( $args['has_password'] ) ) {
			unset( $args['has_password'] );
		}
		if ( isset( $args['post_password'] ) ) {
			unset( $args['post_password'] );
		}
		if ( isset( $args['cache_results'] ) ) {
			unset( $args['cache_results'] );
		}
		if ( isset( $args['update_post_meta_cache'] ) ) {
			unset( $args['update_post_meta_cache'] );
		}
		if ( isset( $args['update_post_term_cache'] ) ) {
			unset( $args['update_post_term_cache'] );
		}

		return $args;
	}

	/**
	 * Fetches the names of visible custom fields in the wp_postmeta table.
	 *
	 * The list is then stored as a comma-separated string in the option
	 * relevanssi_live_ajax_default_allowlist.
	 *
	 * @return array An array of field names.
	 */
	private function populate_default_allowlist(): array {
		global $wpdb;
		$meta_keys = $wpdb->get_col( "SELECT DISTINCT(meta_key) FROM $wpdb->postmeta" );
		$allowlist = array_filter(
			$meta_keys,
			function ( $field ) {
				return substr( $field, 0, 1 ) !== '_';
			}
		);
		update_option( 'relevanssi_live_ajax_default_allowlist', implode( ',', $allowlist ), false );
		return $allowlist;
	}
}
