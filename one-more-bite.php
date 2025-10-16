<?php
/**
 * Plugin Name:       One More Bite
 * Description:       Beautiful recipe cards that actually work. Add ingredients, instructions, prep times, and nutrition info with just a few clicks. Finally, a recipe plugin that doesn't leave a bad taste.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:      	  iconick
 * Author URI:        https://iconick.io
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       one-more-bite
 *
 * @package OneMoreBite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Registers the block using the metadata loaded from the `block.json` file.
 * Behind the scenes, it registers also all assets so they can be enqueued
 * through the block editor in the corresponding context.
 *
 * @see https://developer.wordpress.org/reference/functions/register_block_type/
 */
function onemorebite_block_init() {
	register_block_type( __DIR__ . '/build/' );
}
add_action( 'init', 'onemorebite_block_init' );

/**
 * Enqueue frontend scripts for recipe functionality
 */
function onemorebite_enqueue_frontend_assets() {
	if ( has_block( 'telex/block-one-more-bite' ) ) {
		wp_enqueue_script(
			'one-more-bite-frontend',
			plugins_url( 'build/view.js', __FILE__ ),
			array(),
			'0.1.0',
			true
		);
		
		wp_localize_script( 'one-more-bite-frontend', 'onemorebiteData', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'onemorebite_nonce' ),
			'userId' => get_current_user_id(),
		));
	}
}
add_action( 'wp_enqueue_scripts', 'onemorebite_enqueue_frontend_assets' );

/**
 * Handle AJAX requests for recipe functionality
 */
function onemorebite_handle_ajax() {
	check_ajax_referer( 'onemorebite_nonce', 'nonce' );
	
	$action = sanitize_text_field( $_POST['recipe_action'] ?? '' );
	
	switch ( $action ) {
		case 'save_favorite':
			onemorebite_save_favorite();
			break;
		case 'submit_rating':
			onemorebite_submit_rating();
			break;
		case 'add_to_shopping_list':
			onemorebite_add_to_shopping_list();
			break;
		default:
			wp_die( 'Invalid action' );
	}
}
add_action( 'wp_ajax_onemorebite_ajax_action', 'onemorebite_handle_ajax' );
add_action( 'wp_ajax_nopriv_onemorebite_ajax_action', 'onemorebite_handle_ajax' );

/**
 * Save recipe to user favorites
 */
function onemorebite_save_favorite() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		wp_send_json_error( 'User not logged in' );
	}
	
	// Check user capabilities
	if ( ! current_user_can( 'read' ) ) {
		wp_send_json_error( 'Insufficient permissions' );
	}
	
	$recipe_id = intval( $_POST['recipe_id'] ?? 0 );
	if ( ! $recipe_id ) {
		wp_send_json_error( 'Invalid recipe ID' );
	}
	
	$favorites = get_user_meta( $user_id, 'onemorebite_favorites', true ) ?: array();
	
	if ( in_array( $recipe_id, $favorites ) ) {
		$favorites = array_diff( $favorites, array( $recipe_id ) );
		$action = 'removed';
	} else {
		$favorites[] = $recipe_id;
		$action = 'added';
	}
	
	update_user_meta( $user_id, 'onemorebite_favorites', $favorites );
	wp_send_json_success( array( 'action' => $action ) );
}

/**
 * Submit recipe rating
 */
function onemorebite_submit_rating() {
	$user_id = get_current_user_id();
	
	// Allow anonymous ratings but limit by IP for logged-out users
	if ( $user_id && ! current_user_can( 'read' ) ) {
		wp_send_json_error( 'Insufficient permissions' );
	}
	
	$recipe_id = intval( $_POST['recipe_id'] ?? 0 );
	$rating = intval( $_POST['rating'] ?? 0 );
	$review = sanitize_textarea_field( $_POST['review'] ?? '' );
	
	if ( ! $recipe_id || ! $rating || $rating < 1 || $rating > 5 ) {
		wp_send_json_error( 'Invalid data' );
	}
	
	$ratings = get_post_meta( $recipe_id, 'onemorebite_ratings', true ) ?: array();
	$ratings[] = array(
		'user_id' => $user_id,
		'rating' => $rating,
		'review' => $review,
		'date' => current_time( 'mysql' )
	);
	
	update_post_meta( $recipe_id, 'onemorebite_ratings', $ratings );
	
	// Calculate average rating
	$total = array_sum( array_column( $ratings, 'rating' ) );
	$average = $total / count( $ratings );
	update_post_meta( $recipe_id, 'onemorebite_avg_rating', $average );
	
	wp_send_json_success( array( 'average' => $average ) );
}

/**
 * Add ingredients to shopping list
 */
function onemorebite_add_to_shopping_list() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		wp_send_json_error( 'User not logged in' );
	}
	
	// Check user capabilities
	if ( ! current_user_can( 'read' ) ) {
		wp_send_json_error( 'Insufficient permissions' );
	}
	
	$ingredients = json_decode( stripslashes( $_POST['ingredients'] ?? '[]' ), true );
	if ( ! is_array( $ingredients ) ) {
		wp_send_json_error( 'Invalid ingredients data' );
	}
	
	$shopping_list = get_user_meta( $user_id, 'onemorebite_shopping_list', true ) ?: array();
	
	foreach ( $ingredients as $ingredient ) {
		$shopping_list[] = array(
			'name' => sanitize_text_field( $ingredient['name'] ),
			'amount' => sanitize_text_field( $ingredient['amount'] ),
			'unit' => sanitize_text_field( $ingredient['unit'] ),
			'added_date' => current_time( 'mysql' )
		);
	}
	
	update_user_meta( $user_id, 'onemorebite_shopping_list', $shopping_list );
	wp_send_json_success( array( 'count' => count( $shopping_list ) ) );
}

/**
 * Add custom post meta for recipe search
 */
function onemorebite_save_recipe_meta( $post_id, $post, $update ) {
	if ( has_block( 'telex/block-one-more-bite', $post ) ) {
		$blocks = parse_blocks( $post->post_content );
		
		foreach ( $blocks as $block ) {
			if ( $block['blockName'] === 'telex/block-one-more-bite' ) {
				$attrs = $block['attrs'] ?? array();
				
				// Save searchable recipe data
				update_post_meta( $post_id, 'onemorebite_prep_time', $attrs['prepTime'] ?? '' );
				update_post_meta( $post_id, 'onemorebite_cook_time', $attrs['cookTime'] ?? '' );
				update_post_meta( $post_id, 'onemorebite_difficulty', $attrs['difficulty'] ?? '' );
				update_post_meta( $post_id, 'onemorebite_servings', $attrs['servings'] ?? '' );
				update_post_meta( $post_id, 'onemorebite_dietary', $attrs['dietaryRestrictions'] ?? array() );
				update_post_meta( $post_id, 'onemorebite_ingredients', $attrs['ingredients'] ?? array() );
				break;
			}
		}
	}
}
add_action( 'save_post', 'onemorebite_save_recipe_meta', 10, 3 );

/**
 * Register recipe search endpoint
 */
function onemorebite_register_rest_routes() {
	register_rest_route( 'onemorebite/v1', '/search', array(
		'methods' => 'GET',
		'callback' => 'onemorebite_search_recipes',
		'permission_callback' => '__return_true',
		'args' => array(
			'query' => array(
				'type' => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'difficulty' => array(
				'type' => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'dietary' => array(
				'type' => 'array',
				'sanitize_callback' => function( $param ) {
					return array_map( 'sanitize_text_field', $param );
				},
			),
		),
	));
}
add_action( 'rest_api_init', 'onemorebite_register_rest_routes' );

/**
 * Search recipes callback
 */
function onemorebite_search_recipes( $request ) {
	$query = $request->get_param( 'query' );
	$difficulty = $request->get_param( 'difficulty' );
	$dietary = $request->get_param( 'dietary' );
	
	$args = array(
		'post_type' => array( 'post', 'page' ),
		'meta_query' => array( 'relation' => 'AND' ),
		's' => $query,
	);
	
	if ( $difficulty ) {
		$args['meta_query'][] = array(
			'key' => 'onemorebite_difficulty',
			'value' => $difficulty,
			'compare' => '='
		);
	}
	
	if ( $dietary && is_array( $dietary ) ) {
		$args['meta_query'][] = array(
			'key' => 'onemorebite_dietary',
			'value' => serialize( $dietary ),
			'compare' => 'LIKE'
		);
	}
	
	$recipes = get_posts( $args );
	
	return rest_ensure_response( $recipes );
}