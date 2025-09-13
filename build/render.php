<?php
/**
 * @see https://github.com/WordPress/gutenberg/blob/trunk/docs/reference-guides/block-api/block-metadata.md#render
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get block attributes with safe defaults
$recipe_name = $attributes['recipeName'] ?? '';
$description = $attributes['description'] ?? '';
$recipe_image = $attributes['recipeImage'] ?? array();
$prep_time = $attributes['prepTime'] ?? '';
$cook_time = $attributes['cookTime'] ?? '';
$total_time = $attributes['totalTime'] ?? '';
$servings = $attributes['servings'] ?? '4';
$difficulty = $attributes['difficulty'] ?? 'medium';
$ingredients = $attributes['ingredients'] ?? array();
$instructions = $attributes['instructions'] ?? array();
$nutritional_info = $attributes['nutritionalInfo'] ?? array();
$dietary_restrictions = $attributes['dietaryRestrictions'] ?? array();
$show_nutrition = $attributes['showNutrition'] ?? true;
$show_timer = $attributes['showTimer'] ?? true;
$show_print = $attributes['showPrint'] ?? true;

// Ensure arrays are actually arrays
if ( ! is_array( $ingredients ) ) $ingredients = array();
if ( ! is_array( $instructions ) ) $instructions = array();
if ( ! is_array( $dietary_restrictions ) ) $dietary_restrictions = array();
if ( ! is_array( $nutritional_info ) ) $nutritional_info = array();

// Calculate total time safely
if ( empty( $total_time ) ) {
	$prep = intval( $prep_time );
	$cook = intval( $cook_time );
	$total_time = $prep + $cook;
}

// Helper functions - simplified
if ( ! function_exists( 'omb_format_time' ) ) {
	function omb_format_time( $minutes ) {
		$mins = intval( $minutes );
		if ( $mins <= 0 ) return '';
		
		if ( $mins < 60 ) {
			return $mins . ' min';
		}
		
		$hours = floor( $mins / 60 );
		$remaining = $mins % 60;
		return $hours . 'h' . ( $remaining > 0 ? ' ' . $remaining . 'm' : '' );
	}
}

// Helper function to check if nutritional info has values
if ( ! function_exists( 'omb_has_nutrition_info' ) ) {
	function omb_has_nutrition_info( $nutritional_info ) {
		if ( ! is_array( $nutritional_info ) ) {
			return false;
		}
		
		$fields = array( 'calories', 'protein', 'carbs', 'fat', 'fiber', 'sugar', 'sodium' );
		foreach ( $fields as $field ) {
			if ( isset( $nutritional_info[$field] ) && $nutritional_info[$field] !== '' && $nutritional_info[$field] > 0 ) {
				return true;
			}
		}
		return false;
	}
}

// Basic structured data - minimal to prevent issues
$structured_data = array(
	'@context' => 'https://schema.org/',
	'@type' => 'Recipe',
	'name' => $recipe_name
);

if ( ! empty( $description ) ) {
	$structured_data['description'] = $description;
}

if ( ! empty( $servings ) ) {
	$structured_data['recipeYield'] = $servings . ' servings';
}

// Add ingredients
if ( ! empty( $ingredients ) ) {
	$structured_data['recipeIngredient'] = array();
	foreach ( $ingredients as $ingredient ) {
		if ( is_array( $ingredient ) && ! empty( $ingredient['name'] ) ) {
			$text = '';
			if ( ! empty( $ingredient['amount'] ) ) $text .= $ingredient['amount'] . ' ';
			if ( ! empty( $ingredient['unit'] ) ) $text .= $ingredient['unit'] . ' ';
			$text .= $ingredient['name'];
			$structured_data['recipeIngredient'][] = trim( $text );
		}
	}
}

// Add instructions
if ( ! empty( $instructions ) ) {
	$structured_data['recipeInstructions'] = array();
	foreach ( $instructions as $instruction ) {
		if ( is_array( $instruction ) && ! empty( $instruction['step'] ) ) {
			$structured_data['recipeInstructions'][] = array(
				'@type' => 'HowToStep',
				'text' => wp_strip_all_tags( $instruction['step'] )
			);
		}
	}
}

// Check if footer has content
$has_dietary = ! empty( $dietary_restrictions ) && count( array_filter( $dietary_restrictions ) ) > 0;
$has_nutrition_info = omb_has_nutrition_info( $nutritional_info );
$has_footer = $has_dietary;

?>

<script type="application/ld+json">
<?php echo wp_json_encode( $structured_data, JSON_UNESCAPED_SLASHES ); ?>
</script>

<div <?php echo get_block_wrapper_attributes(); ?>>
	<div class="recipe-card">
		<!-- Recipe Header -->
		<div class="recipe-header">
			<?php if ( ! empty( $recipe_image['url'] ) ) : ?>
				<img src="<?php echo esc_url( $recipe_image['url'] ); ?>" 
					 alt="<?php echo esc_attr( $recipe_name ); ?>" 
					 class="recipe-image">
			<?php endif; ?>
			
			<?php if ( ! empty( $recipe_name ) ) : ?>
				<h1 class="recipe-title"><?php echo esc_html( $recipe_name ); ?></h1>
			<?php endif; ?>
			
			<?php if ( ! empty( $description ) ) : ?>
				<div class="recipe-description">
					<?php echo wp_kses_post( wpautop( $description ) ); ?>
				</div>
			<?php endif; ?>
		</div>

		<!-- Recipe Meta -->
		<div class="recipe-meta">
			<?php if ( ! empty( $prep_time ) && intval( $prep_time ) > 0 ) : ?>
				<div class="meta-item" data-prep-time="<?php echo esc_attr( $prep_time ); ?>">
					<span class="meta-value"><?php echo omb_format_time( $prep_time ); ?></span>
					<span class="meta-label"><?php esc_html_e( 'Prep Time', 'one-more-bite-wp' ); ?></span>
				</div>
			<?php endif; ?>
			
			<?php if ( ! empty( $cook_time ) && intval( $cook_time ) > 0 ) : ?>
				<div class="meta-item" data-cook-time="<?php echo esc_attr( $cook_time ); ?>">
					<span class="meta-value"><?php echo omb_format_time( $cook_time ); ?></span>
					<span class="meta-label"><?php esc_html_e( 'Cook Time', 'one-more-bite-wp' ); ?></span>
				</div>
			<?php endif; ?>
			
			<div class="meta-item">
				<span class="meta-value servings-value"><?php echo esc_html( $servings ); ?></span>
				<span class="meta-label"><?php esc_html_e( 'Servings', 'one-more-bite-wp' ); ?></span>
			</div>
			
			<?php if ( ! empty( $difficulty ) ) : ?>
				<div class="meta-item">
					<span class="meta-value"><?php echo esc_html( ucfirst( $difficulty ) ); ?></span>
					<span class="meta-label"><?php esc_html_e( 'Difficulty', 'one-more-bite-wp' ); ?></span>
				</div>
			<?php endif; ?>
		</div>

		<!-- Recipe Actions -->
		<div class="recipe-actions">
			<div class="recipe-scaling">
				<label for="recipe-scale"><?php esc_html_e( 'Scale Recipe:', 'one-more-bite-wp' ); ?></label>
				<select id="recipe-scale">
					<option value="0.5">½x</option>
					<option value="1" selected>1x</option>
					<option value="1.5">1½x</option>
					<option value="2">2x</option>
				</select>
			</div>
			
			<div class="recipe-tools">
				<?php if ( $show_print ) : ?>
					<button class="print-btn">🖨️ <?php esc_html_e( 'Print', 'one-more-bite-wp' ); ?></button>
				<?php endif; ?>
			</div>
		</div>

		<!-- Recipe Content -->
		<div class="recipe-content">
			<!-- Ingredients -->
			<?php if ( ! empty( $ingredients ) ) : ?>
				<div class="ingredients-section">
					<h3><?php esc_html_e( 'Ingredients', 'one-more-bite-wp' ); ?></h3>
					<div class="ingredients-list">
						<?php foreach ( $ingredients as $index => $ingredient ) : ?>
							<?php if ( is_array( $ingredient ) && ! empty( $ingredient['name'] ) ) : ?>
								<div class="ingredient-item">
									<div class="ingredient-text">
										<?php if ( ! empty( $ingredient['amount'] ) ) : ?>
											<span class="ingredient-amount"><?php echo esc_html( $ingredient['amount'] ); ?></span>
										<?php endif; ?>
										
										<?php if ( ! empty( $ingredient['unit'] ) ) : ?>
											<span class="ingredient-unit"><?php echo esc_html( $ingredient['unit'] ); ?></span>
										<?php endif; ?>
										
										<span class="ingredient-name"><?php echo esc_html( $ingredient['name'] ); ?></span>
										
										<?php if ( ! empty( $ingredient['notes'] ) ) : ?>
											<span class="ingredient-notes"><?php echo esc_html( $ingredient['notes'] ); ?></span>
										<?php endif; ?>
									</div>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<!-- Instructions -->
			<?php if ( ! empty( $instructions ) ) : ?>
				<div class="instructions-section">
					<h3><?php esc_html_e( 'Instructions', 'one-more-bite-wp' ); ?></h3>
					<ol class="instructions-list">
						<?php foreach ( $instructions as $index => $instruction ) : ?>
							<?php if ( is_array( $instruction ) && ! empty( $instruction['step'] ) ) : ?>
								<li class="instruction-item">
									<div class="instruction-content">
										<div class="instruction-text">
											<?php echo wp_kses_post( wpautop( $instruction['step'] ) ); ?>
										</div>
									</div>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ol>
				</div>
			<?php endif; ?>
		</div>

		<!-- Nutritional Information -->
		<?php if ( $show_nutrition && $has_nutrition_info ) : ?>
			<div class="nutrition-info">
				<h3><?php esc_html_e( 'Nutritional Information', 'one-more-bite-wp' ); ?> <em>(<?php esc_html_e( 'per serving', 'one-more-bite-wp' ); ?>)</em></h3>
				<div class="nutrition-grid">
					<?php if ( isset( $nutritional_info['calories'] ) && $nutritional_info['calories'] !== '' && $nutritional_info['calories'] > 0 ) : ?>
						<div class="nutrition-item">
							<span class="nutrition-value" data-original-value="<?php echo esc_attr( $nutritional_info['calories'] ); ?>"><?php echo esc_html( $nutritional_info['calories'] ); ?></span>
							<span class="nutrition-label"><?php esc_html_e( 'Calories', 'one-more-bite-wp' ); ?></span>
						</div>
					<?php endif; ?>
					
					<?php if ( isset( $nutritional_info['protein'] ) && $nutritional_info['protein'] !== '' && $nutritional_info['protein'] > 0 ) : ?>
						<div class="nutrition-item">
							<span class="nutrition-value" data-original-value="<?php echo esc_attr( $nutritional_info['protein'] ); ?>"><?php echo esc_html( $nutritional_info['protein'] ); ?>g</span>
							<span class="nutrition-label"><?php esc_html_e( 'Protein', 'one-more-bite-wp' ); ?></span>
						</div>
					<?php endif; ?>
					
					<?php if ( isset( $nutritional_info['carbs'] ) && $nutritional_info['carbs'] !== '' && $nutritional_info['carbs'] > 0 ) : ?>
						<div class="nutrition-item">
							<span class="nutrition-value" data-original-value="<?php echo esc_attr( $nutritional_info['carbs'] ); ?>"><?php echo esc_html( $nutritional_info['carbs'] ); ?>g</span>
							<span class="nutrition-label"><?php esc_html_e( 'Carbohydrates', 'one-more-bite-wp' ); ?></span>
						</div>
					<?php endif; ?>
					
					<?php if ( isset( $nutritional_info['fat'] ) && $nutritional_info['fat'] !== '' && $nutritional_info['fat'] > 0 ) : ?>
						<div class="nutrition-item">
							<span class="nutrition-value" data-original-value="<?php echo esc_attr( $nutritional_info['fat'] ); ?>"><?php echo esc_html( $nutritional_info['fat'] ); ?>g</span>
							<span class="nutrition-label"><?php esc_html_e( 'Fat', 'one-more-bite-wp' ); ?></span>
						</div>
					<?php endif; ?>
					
					<?php if ( isset( $nutritional_info['fiber'] ) && $nutritional_info['fiber'] !== '' && $nutritional_info['fiber'] > 0 ) : ?>
						<div class="nutrition-item">
							<span class="nutrition-value" data-original-value="<?php echo esc_attr( $nutritional_info['fiber'] ); ?>"><?php echo esc_html( $nutritional_info['fiber'] ); ?>g</span>
							<span class="nutrition-label"><?php esc_html_e( 'Fiber', 'one-more-bite-wp' ); ?></span>
						</div>
					<?php endif; ?>
					
					<?php if ( isset( $nutritional_info['sugar'] ) && $nutritional_info['sugar'] !== '' && $nutritional_info['sugar'] > 0 ) : ?>
						<div class="nutrition-item">
							<span class="nutrition-value" data-original-value="<?php echo esc_attr( $nutritional_info['sugar'] ); ?>"><?php echo esc_html( $nutritional_info['sugar'] ); ?>g</span>
							<span class="nutrition-label"><?php esc_html_e( 'Sugar', 'one-more-bite-wp' ); ?></span>
						</div>
					<?php endif; ?>
					
					<?php if ( isset( $nutritional_info['sodium'] ) && $nutritional_info['sodium'] !== '' && $nutritional_info['sodium'] > 0 ) : ?>
						<div class="nutrition-item">
							<span class="nutrition-value" data-original-value="<?php echo esc_attr( $nutritional_info['sodium'] ); ?>"><?php echo esc_html( $nutritional_info['sodium'] ); ?>mg</span>
							<span class="nutrition-label"><?php esc_html_e( 'Sodium', 'one-more-bite-wp' ); ?></span>
						</div>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<!-- Recipe Footer -->
		<?php if ( $has_footer ) : ?>
			<div class="recipe-footer">
				<?php if ( $has_dietary ) : ?>
					<div class="dietary-restrictions">
						<?php foreach ( $dietary_restrictions as $diet ) : ?>
							<?php if ( ! empty( $diet ) ) : ?>
								<span class="diet-tag"><?php echo esc_html( ucfirst( str_replace( '-', ' ', $diet ) ) ); ?></span>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</div>