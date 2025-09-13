/**
 * Retrieves the translation of text.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-i18n/
 */
import { __ } from '@wordpress/i18n';

/**
 * React hook that is used to mark the block wrapper element.
 * It provides all the necessary props like the class name.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-block-editor/#useblockprops
 */
import { 
	useBlockProps, 
	MediaUpload, 
	MediaUploadCheck, 
	RichText, 
	InspectorControls, 
	BlockControls 
} from '@wordpress/block-editor';

import { 
	PanelBody, 
	TextControl, 
	TextareaControl,
	SelectControl, 
	ToggleControl, 
	Button, 
	CheckboxControl,
	Card,
	CardBody,
	ExternalLink,
	ToolbarGroup, 
	ToolbarButton 
} from '@wordpress/components';

import { useState, useEffect, useMemo, useCallback } from '@wordpress/element';

import { 
	media,
	plus,
	trash
} from '@wordpress/icons';

/**
 * Lets webpack process CSS, SASS or SCSS files referenced in JavaScript files.
 * Those files can contain any CSS code that gets applied to the editor.
 *
 * @see https://www.npmjs.com/package/@wordpress/scripts#using-css
 */
import './editor.scss';

/**
 * The edit function describes the structure of your block in the context of the
 * editor. This represents what the editor will render when the block is used.
 */
export default function Edit({ attributes, setAttributes }) {
	const {
		recipeName = '',
		description = '',
		recipeImage = {},
		prepTime = '',
		cookTime = '',
		servings = '4',
		difficulty = 'medium',
		ingredients = [],
		instructions = [],
		nutritionalInfo = {},
		dietaryRestrictions = [],
		showNutrition = true,
		showPrint = true
	} = attributes;

	// Calculate total time with useEffect to avoid infinite loops
	useEffect(() => {
		const prep = parseInt(prepTime) || 0;
		const cook = parseInt(cookTime) || 0;
		const total = prep + cook;
		
		if (total > 0 && total.toString() !== attributes.totalTime) {
			setAttributes({ totalTime: total.toString() });
		}
	}, [prepTime, cookTime, attributes.totalTime, setAttributes]);

	// Optimized callbacks with useCallback to prevent re-renders
	const addIngredient = useCallback(() => {
		const newIngredients = [...ingredients, { name: '', amount: '', unit: 'cup', notes: '' }];
		setAttributes({ ingredients: newIngredients });
	}, [ingredients, setAttributes]);

	const removeIngredient = useCallback((index) => {
		const newIngredients = ingredients.filter((_, i) => i !== index);
		setAttributes({ ingredients: newIngredients });
	}, [ingredients, setAttributes]);

	const updateIngredient = useCallback((index, field, value) => {
		const newIngredients = [...ingredients];
		newIngredients[index] = { ...newIngredients[index], [field]: value };
		setAttributes({ ingredients: newIngredients });
	}, [ingredients, setAttributes]);

	const addInstruction = useCallback(() => {
		const newInstructions = [...instructions, { step: '', image: '' }];
		setAttributes({ instructions: newInstructions });
	}, [instructions, setAttributes]);

	const removeInstruction = useCallback((index) => {
		const newInstructions = instructions.filter((_, i) => i !== index);
		setAttributes({ instructions: newInstructions });
	}, [instructions, setAttributes]);

	const updateInstruction = useCallback((index, field, value) => {
		const newInstructions = [...instructions];
		newInstructions[index] = { ...newInstructions[index], [field]: value };
		setAttributes({ instructions: newInstructions });
	}, [instructions, setAttributes]);

	// Optimized dietary restriction handler
	const toggleDietaryRestriction = useCallback((diet, checked) => {
		const newRestrictions = checked 
			? [...dietaryRestrictions, diet]
			: dietaryRestrictions.filter(d => d !== diet);
		setAttributes({ dietaryRestrictions: newRestrictions });
	}, [dietaryRestrictions, setAttributes]);

	// Update nutritional info
	const updateNutritionalInfo = useCallback((field, value) => {
		const newNutritionalInfo = { ...nutritionalInfo, [field]: value };
		setAttributes({ nutritionalInfo: newNutritionalInfo });
	}, [nutritionalInfo, setAttributes]);

	const blockProps = useBlockProps({
		className: 'one-more-bite-editor'
	});

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Recipe Settings', 'one-more-bite-wp')} initialOpen={true}>
					<TextControl
						label={__('Prep Time (minutes)', 'one-more-bite-wp')}
						value={prepTime}
						onChange={(value) => setAttributes({ prepTime: value })}
						type="number"
					/>

					<TextControl
						label={__('Cook Time (minutes)', 'one-more-bite-wp')}
						value={cookTime}
						onChange={(value) => setAttributes({ cookTime: value })}
						type="number"
					/>

					<TextControl
						label={__('Servings', 'one-more-bite-wp')}
						value={servings}
						onChange={(value) => setAttributes({ servings: value })}
						type="number"
					/>

					<SelectControl
						label={__('Difficulty', 'one-more-bite-wp')}
						value={difficulty}
						options={[
							{ label: __('Easy', 'one-more-bite-wp'), value: 'easy' },
							{ label: __('Medium', 'one-more-bite-wp'), value: 'medium' },
							{ label: __('Hard', 'one-more-bite-wp'), value: 'hard' }
						]}
						onChange={(value) => setAttributes({ difficulty: value })}
					/>
				</PanelBody>

				<PanelBody title={__('Nutritional Information', 'one-more-bite-wp')} initialOpen={false}>
					<p style={{ fontSize: '0.875rem', color: '#666', marginBottom: '1rem' }}>
						{__('Enter custom values for all nutritional information. All fields are optional.', 'one-more-bite-wp')}
					</p>
					
					<TextControl
						label={__('Calories (per serving)', 'one-more-bite-wp')}
						value={nutritionalInfo.calories || ''}
						onChange={(value) => updateNutritionalInfo('calories', value ? parseInt(value) || 0 : '')}
						type="number"
					/>

					<TextControl
						label={__('Protein (grams per serving)', 'one-more-bite-wp')}
						value={nutritionalInfo.protein || ''}
						onChange={(value) => updateNutritionalInfo('protein', value ? parseInt(value) || 0 : '')}
						type="number"
					/>

					<TextControl
						label={__('Carbohydrates (grams per serving)', 'one-more-bite-wp')}
						value={nutritionalInfo.carbs || ''}
						onChange={(value) => updateNutritionalInfo('carbs', value ? parseInt(value) || 0 : '')}
						type="number"
					/>

					<TextControl
						label={__('Fat (grams per serving)', 'one-more-bite-wp')}
						value={nutritionalInfo.fat || ''}
						onChange={(value) => updateNutritionalInfo('fat', value ? parseInt(value) || 0 : '')}
						type="number"
					/>

					<TextControl
						label={__('Fiber (grams per serving)', 'one-more-bite-wp')}
						value={nutritionalInfo.fiber || ''}
						onChange={(value) => updateNutritionalInfo('fiber', value ? parseInt(value) || 0 : '')}
						type="number"
					/>

					<TextControl
						label={__('Sugar (grams per serving)', 'one-more-bite-wp')}
						value={nutritionalInfo.sugar || ''}
						onChange={(value) => updateNutritionalInfo('sugar', value ? parseInt(value) || 0 : '')}
						type="number"
					/>

					<TextControl
						label={__('Sodium (mg per serving)', 'one-more-bite-wp')}
						value={nutritionalInfo.sodium || ''}
						onChange={(value) => updateNutritionalInfo('sodium', value ? parseInt(value) || 0 : '')}
						type="number"
					/>

					{Object.keys(nutritionalInfo).some(key => nutritionalInfo[key]) && (
						<Button
							isSecondary
							onClick={() => setAttributes({ nutritionalInfo: {} })}
							style={{ marginTop: '1rem' }}
						>
							{__('Clear All Values', 'one-more-bite-wp')}
						</Button>
					)}
				</PanelBody>

				<PanelBody title={__('Dietary Restrictions', 'one-more-bite-wp')}>
					{['vegetarian', 'vegan', 'gluten-free', 'dairy-free', 'keto', 'low-carb'].map(diet => (
						<CheckboxControl
							key={diet}
							label={__(diet.charAt(0).toUpperCase() + diet.slice(1).replace('-', ' '), 'one-more-bite-wp')}
							checked={dietaryRestrictions.includes(diet)}
							onChange={(checked) => toggleDietaryRestriction(diet, checked)}
						/>
					))}
				</PanelBody>

				<PanelBody title={__('Display Options', 'one-more-bite-wp')}>
					<ToggleControl
						label={__('Show Nutrition Info', 'one-more-bite-wp')}
						checked={showNutrition}
						onChange={(value) => setAttributes({ showNutrition: value })}
					/>
					<ToggleControl
						label={__('Show Print Button', 'one-more-bite-wp')}
						checked={showPrint}
						onChange={(value) => setAttributes({ showPrint: value })}
					/>
				</PanelBody>

				<PanelBody title={__('SEO & Rich Snippets', 'one-more-bite-wp')} initialOpen={false}>
					<p>{__('This recipe includes Google Recipe structured data for enhanced search visibility and rich snippets in search results.', 'one-more-bite-wp')}</p>
					<div className="schema-items">
						<span className="schema-tag">✓ {__('Recipe Name', 'one-more-bite-wp')}</span>
						<span className="schema-tag">✓ {__('Description', 'one-more-bite-wp')}</span>
						<span className="schema-tag">✓ {__('Ingredients List', 'one-more-bite-wp')}</span>
						<span className="schema-tag">✓ {__('Instructions', 'one-more-bite-wp')}</span>
						<span className="schema-tag">✓ {__('Prep/Cook Time', 'one-more-bite-wp')}</span>
						<span className="schema-tag">✓ {__('Servings', 'one-more-bite-wp')}</span>
						<span className="schema-tag">✓ {__('Nutrition Info', 'one-more-bite-wp')}</span>
						<span className="schema-tag">✓ {__('Dietary Restrictions', 'one-more-bite-wp')}</span>
						{recipeImage?.url && <span className="schema-tag">✓ {__('Recipe Image', 'one-more-bite-wp')}</span>}
					</div>
					<p style={{ fontSize: '0.875rem', color: '#666', marginTop: '1rem' }}>
						{__('Structured data is automatically generated when you publish this recipe, helping it appear in Google\'s recipe search results with ratings, cook time, and images.', 'one-more-bite-wp')}
					</p>
				</PanelBody>

				<PanelBody title={__('Powered by Telex', 'one-more-bite-wp')} initialOpen={false}>
					<p>{__('Telex is basically the J.A.R.V.I.S of WordPress development - an AI that builds blocks so you don\'t have to.', 'one-more-bite-wp')}</p>
					<ExternalLink href="https://telex.automattic.ai">
						{__('Learn more about Telex', 'one-more-bite-wp')}
					</ExternalLink>
				</PanelBody>
			</InspectorControls>

			<BlockControls>
				<ToolbarGroup>
					<MediaUploadCheck>
						<MediaUpload
							onSelect={(media) => setAttributes({ recipeImage: media })}
							allowedTypes={['image']}
							value={recipeImage?.id}
							render={({ open }) => (
								<ToolbarButton
									icon={media}
									label={__('Add Recipe Image', 'one-more-bite-wp')}
									onClick={open}
								/>
							)}
						/>
					</MediaUploadCheck>
				</ToolbarGroup>
			</BlockControls>

			<div {...blockProps}>
				<Card>
					<CardBody>
						{/* Recipe Header */}
						<div className="recipe-header">
							<TextControl
								placeholder={__('Enter recipe name...', 'one-more-bite-wp')}
								value={recipeName}
								onChange={(value) => setAttributes({ recipeName: value })}
								className="recipe-name-input"
							/>
							
							<TextareaControl
								label={__('Recipe Description', 'one-more-bite-wp')}
								placeholder={__('Brief description of your recipe...', 'one-more-bite-wp')}
								value={description}
								onChange={(value) => setAttributes({ description: value })}
								rows={3}
							/>
							
							{recipeImage?.url && (
								<div className="recipe-image-preview">
									<img 
										src={recipeImage.url} 
										alt={recipeName || ''}
										style={{ maxWidth: '200px', height: 'auto' }}
									/>
								</div>
							)}
						</div>

						{/* Recipe Info */}
						<div className="recipe-meta">
							<div className="recipe-times">
								<div>
									<strong>{__('Prep:', 'one-more-bite-wp')}</strong> {prepTime || '0'} {__('min', 'one-more-bite-wp')}
								</div>
								<div>
									<strong>{__('Cook:', 'one-more-bite-wp')}</strong> {cookTime || '0'} {__('min', 'one-more-bite-wp')}
								</div>
								<div>
									<strong>{__('Servings:', 'one-more-bite-wp')}</strong> {servings}
								</div>
							</div>
						</div>

						{/* Ingredients Section */}
						<div className="recipe-section">
							<h3>
								{__('Ingredients', 'one-more-bite-wp')}
								<Button 
									variant="secondary" 
									onClick={addIngredient}
									icon={plus}
									size="small"
								>
									{__('Add', 'one-more-bite-wp')}
								</Button>
							</h3>
							
							<div className="ingredients-list">
								{ingredients.map((ingredient, index) => (
									<div 
										key={index}
										className="ingredient-item"
									>
										<TextControl
											placeholder={__('Ingredient name', 'one-more-bite-wp')}
											value={ingredient.name || ''}
											onChange={(value) => updateIngredient(index, 'name', value)}
											className="ingredient-name"
										/>
										
										<TextControl
											placeholder={__('Amount', 'one-more-bite-wp')}
											value={ingredient.amount || ''}
											onChange={(value) => updateIngredient(index, 'amount', value)}
											type="text"
											className="ingredient-amount"
										/>
										
										<SelectControl
											value={ingredient.unit || 'cup'}
											options={[
												{ label: __('cups', 'one-more-bite-wp'), value: 'cup' },
												{ label: __('tbsp', 'one-more-bite-wp'), value: 'tbsp' },
												{ label: __('tsp', 'one-more-bite-wp'), value: 'tsp' },
												{ label: __('oz', 'one-more-bite-wp'), value: 'oz' },
												{ label: __('lb', 'one-more-bite-wp'), value: 'lb' },
												{ label: __('g', 'one-more-bite-wp'), value: 'g' },
												{ label: __('kg', 'one-more-bite-wp'), value: 'kg' }
											]}
											onChange={(value) => updateIngredient(index, 'unit', value)}
											className="ingredient-unit"
										/>
										
										<Button 
											onClick={() => removeIngredient(index)}
											icon={trash}
											isDestructive
											size="small"
										/>
									</div>
								))}
							</div>
						</div>

						{/* Instructions Section */}
						<div className="recipe-section">
							<h3>
								{__('Instructions', 'one-more-bite-wp')}
								<Button 
									variant="secondary" 
									onClick={addInstruction}
									icon={plus}
									size="small"
								>
									{__('Add', 'one-more-bite-wp')}
								</Button>
							</h3>
							
							<div className="instructions-list">
								{instructions.map((instruction, index) => (
									<div 
										key={index}
										className="instruction-item"
									>
										<div className="instruction-number">{index + 1}</div>
										
										<div className="instruction-content">
											<RichText
												tagName="div"
												placeholder={__('Enter instruction step...', 'one-more-bite-wp')}
												value={instruction.step || ''}
												onChange={(value) => updateInstruction(index, 'step', value)}
												className="instruction-text"
												allowedFormats={['core/bold', 'core/italic']}
											/>
										</div>
										
										<Button 
											onClick={() => removeInstruction(index)}
											icon={trash}
											isDestructive
											size="small"
										/>
									</div>
								))}
							</div>
						</div>

						{/* Nutritional Information Preview */}
						{showNutrition && Object.keys(nutritionalInfo).some(key => nutritionalInfo[key]) && (
							<div className="nutrition-preview">
								<h3>{__('Nutritional Information', 'one-more-bite-wp')} <em>({__('per serving', 'one-more-bite-wp')})</em></h3>
								<div className="nutrition-grid">
									{nutritionalInfo.calories && (
										<div><strong>{__('Calories:', 'one-more-bite-wp')}</strong> {nutritionalInfo.calories}</div>
									)}
									{nutritionalInfo.protein && (
										<div><strong>{__('Protein:', 'one-more-bite-wp')}</strong> {nutritionalInfo.protein}g</div>
									)}
									{nutritionalInfo.carbs && (
										<div><strong>{__('Carbs:', 'one-more-bite-wp')}</strong> {nutritionalInfo.carbs}g</div>
									)}
									{nutritionalInfo.fat && (
										<div><strong>{__('Fat:', 'one-more-bite-wp')}</strong> {nutritionalInfo.fat}g</div>
									)}
									{nutritionalInfo.fiber && (
										<div><strong>{__('Fiber:', 'one-more-bite-wp')}</strong> {nutritionalInfo.fiber}g</div>
									)}
									{nutritionalInfo.sugar && (
										<div><strong>{__('Sugar:', 'one-more-bite-wp')}</strong> {nutritionalInfo.sugar}g</div>
									)}
									{nutritionalInfo.sodium && (
										<div><strong>{__('Sodium:', 'one-more-bite-wp')}</strong> {nutritionalInfo.sodium}mg</div>
									)}
								</div>
							</div>
						)}
					</CardBody>
				</Card>
			</div>
		</>
	);
}