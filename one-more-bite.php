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
function telex_one_more_bite_block_init() {
	register_block_type( __DIR__ . '/build/' );
}
add_action( 'init', 'telex_one_more_bite_block_init' );

/**
 * Enqueue frontend scripts for recipe functionality
 */
function recipe_block_enqueue_frontend_assets() {
	if ( has_block( 'telex/block-one-more-bite' ) ) {
		wp_enqueue_script(
			'one-more-bite-frontend',
			plugins_url( 'build/view.js', __FILE__ ),
			array(),
			'0.1.0',
			true
		);
		
		wp_localize_script( 'one-more-bite-frontend', 'recipeBlockData', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'recipe_block_nonce' ),
			'userId' => get_current_user_id(),
		));
	}
}
add_action( 'wp_enqueue_scripts', 'recipe_block_enqueue_frontend_assets' );

/**
 * Handle AJAX requests for recipe functionality
 */
function recipe_block_handle_ajax() {
	check_ajax_referer( 'recipe_block_nonce', 'nonce' );
	
	$action = sanitize_text_field( $_POST['recipe_action'] ?? '' );
	
	switch ( $action ) {
		case 'save_favorite':
			recipe_block_save_favorite();
			break;
		case 'submit_rating':
			recipe_block_submit_rating();
			break;
		case 'add_to_shopping_list':
			recipe_block_add_to_shopping_list();
			break;
		default:
			wp_die( 'Invalid action' );
	}
}
add_action( 'wp_ajax_recipe_block_action', 'recipe_block_handle_ajax' );
add_action( 'wp_ajax_nopriv_recipe_block_action', 'recipe_block_handle_ajax' );

/**
 * Save recipe to user favorites
 */
function recipe_block_save_favorite() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		wp_send_json_error( 'User not logged in' );
	}
	
	$recipe_id = intval( $_POST['recipe_id'] ?? 0 );
	if ( ! $recipe_id ) {
		wp_send_json_error( 'Invalid recipe ID' );
	}
	
	$favorites = get_user_meta( $user_id, 'recipe_favorites', true ) ?: array();
	
	if ( in_array( $recipe_id, $favorites ) ) {
		$favorites = array_diff( $favorites, array( $recipe_id ) );
		$action = 'removed';
	} else {
		$favorites[] = $recipe_id;
		$action = 'added';
	}
	
	update_user_meta( $user_id, 'recipe_favorites', $favorites );
	wp_send_json_success( array( 'action' => $action ) );
}

/**
 * Submit recipe rating
 */
function recipe_block_submit_rating() {
	$user_id = get_current_user_id();
	$recipe_id = intval( $_POST['recipe_id'] ?? 0 );
	$rating = intval( $_POST['rating'] ?? 0 );
	$review = sanitize_textarea_field( $_POST['review'] ?? '' );
	
	if ( ! $recipe_id || ! $rating || $rating < 1 || $rating > 5 ) {
		wp_send_json_error( 'Invalid data' );
	}
	
	$ratings = get_post_meta( $recipe_id, 'recipe_ratings', true ) ?: array();
	$ratings[] = array(
		'user_id' => $user_id,
		'rating' => $rating,
		'review' => $review,
		'date' => current_time( 'mysql' )
	);
	
	update_post_meta( $recipe_id, 'recipe_ratings', $ratings );
	
	// Calculate average rating
	$total = array_sum( array_column( $ratings, 'rating' ) );
	$average = $total / count( $ratings );
	update_post_meta( $recipe_id, 'recipe_average_rating', $average );
	
	wp_send_json_success( array( 'average' => $average ) );
}

/**
 * Add ingredients to shopping list
 */
function recipe_block_add_to_shopping_list() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		wp_send_json_error( 'User not logged in' );
	}
	
	$ingredients = json_decode( stripslashes( $_POST['ingredients'] ?? '[]' ), true );
	if ( ! is_array( $ingredients ) ) {
		wp_send_json_error( 'Invalid ingredients data' );
	}
	
	$shopping_list = get_user_meta( $user_id, 'recipe_shopping_list', true ) ?: array();
	
	foreach ( $ingredients as $ingredient ) {
		$shopping_list[] = array(
			'name' => sanitize_text_field( $ingredient['name'] ),
			'amount' => sanitize_text_field( $ingredient['amount'] ),
			'unit' => sanitize_text_field( $ingredient['unit'] ),
			'added_date' => current_time( 'mysql' )
		);
	}
	
	update_user_meta( $user_id, 'recipe_shopping_list', $shopping_list );
	wp_send_json_success( array( 'count' => count( $shopping_list ) ) );
}

/**
 * Add custom post meta for recipe search
 */
function recipe_block_save_recipe_meta( $post_id, $post, $update ) {
	if ( has_block( 'telex/block-one-more-bite', $post ) ) {
		$blocks = parse_blocks( $post->post_content );
		
		foreach ( $blocks as $block ) {
			if ( $block['blockName'] === 'telex/block-one-more-bite' ) {
				$attrs = $block['attrs'] ?? array();
				
				// Save searchable recipe data
				update_post_meta( $post_id, 'recipe_prep_time', $attrs['prepTime'] ?? '' );
				update_post_meta( $post_id, 'recipe_cook_time', $attrs['cookTime'] ?? '' );
				update_post_meta( $post_id, 'recipe_difficulty', $attrs['difficulty'] ?? '' );
				update_post_meta( $post_id, 'recipe_servings', $attrs['servings'] ?? '' );
				update_post_meta( $post_id, 'recipe_dietary_restrictions', $attrs['dietaryRestrictions'] ?? array() );
				update_post_meta( $post_id, 'recipe_ingredients', $attrs['ingredients'] ?? array() );
				break;
			}
		}
	}
}
add_action( 'save_post', 'recipe_block_save_recipe_meta', 10, 3 );

/**
 * Register recipe search endpoint
 */
function recipe_block_register_rest_routes() {
	register_rest_route( 'one-more-bite/v1', '/search', array(
		'methods' => 'GET',
		'callback' => 'recipe_block_search_recipes',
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
add_action( 'rest_api_init', 'recipe_block_register_rest_routes' );

/**
 * Search recipes callback
 */
function recipe_block_search_recipes( $request ) {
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
			'key' => 'recipe_difficulty',
			'value' => $difficulty,
			'compare' => '='
		);
	}
	
	if ( $dietary && is_array( $dietary ) ) {
		$args['meta_query'][] = array(
			'key' => 'recipe_dietary_restrictions',
			'value' => serialize( $dietary ),
			'compare' => 'LIKE'
		);
	}
	
	$recipes = get_posts( $args );
	
	return rest_ensure_response( $recipes );
}