/**
 * Frontend JavaScript for One More Bite - Streamlined mobile-optimized version
 * Handles core interactive features with better error handling and mobile optimization
 */

// Wait for DOM to be fully loaded
if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', initRecipeBlocks);
} else {
	initRecipeBlocks();
}

function initRecipeBlocks() {
	// Safety check
	if (typeof document === 'undefined') {
		return;
	}
	
	const recipeBlocks = document.querySelectorAll('.wp-block-telex-block-one-more-bite');
	
	if (!recipeBlocks || recipeBlocks.length === 0) {
		return;
	}
	
	recipeBlocks.forEach(block => {
		try {
			initRecipeScaling(block);
			initPrintFunction(block);
		} catch (error) {
			console.error('Error initializing recipe block:', error);
		}
	});
}

/**
 * Recipe Scaling Functionality - Mobile optimized
 */
function initRecipeScaling(block) {
	if (!block) return;
	
	const scalingSelect = block.querySelector('#recipe-scale');
	if (!scalingSelect) return;

	const originalIngredients = [];
	const ingredientAmounts = block.querySelectorAll('.ingredient-amount');
	const servingsDisplay = block.querySelector('.servings-value');
	const originalServings = parseInt(servingsDisplay?.textContent || '4');

	// Store original values
	if (ingredientAmounts) {
		ingredientAmounts.forEach(amount => {
			originalIngredients.push(parseFloat(amount.textContent) || 0);
		});
	}

	scalingSelect.addEventListener('change', function() {
		try {
			const scalingFactor = parseFloat(this.value);
			
			// Update ingredient amounts
			if (ingredientAmounts) {
				ingredientAmounts.forEach((amount, index) => {
					if (originalIngredients[index] !== undefined) {
						const newAmount = originalIngredients[index] * scalingFactor;
						amount.textContent = formatAmount(newAmount);
					}
				});
			}

			// Update servings
			if (servingsDisplay) {
				const newServings = Math.round(originalServings * scalingFactor);
				servingsDisplay.textContent = newServings;
			}

			// Update nutritional information
			updateNutritionalInfo(block, scalingFactor);
			
			// Provide user feedback on mobile
			if (window.innerWidth <= 768) {
				showMobileToast(`Recipe scaled to ${this.value}x`);
			}
		} catch (error) {
			console.error('Error scaling recipe:', error);
		}
	});
}

/**
 * Print Functionality
 */
function initPrintFunction(block) {
	if (!block || typeof window === 'undefined') return;
	
	const printBtn = block.querySelector('.print-btn');
	if (!printBtn) return;

	printBtn.addEventListener('click', function() {
		try {
			// Mobile feedback
			if (window.innerWidth <= 768) {
				showMobileToast('Opening print dialog...');
			}
			
			window.print();
		} catch (error) {
			console.error('Error printing:', error);
			alert('Print function not available');
		}
	});
}

/**
 * Mobile-friendly toast notifications
 */
function showMobileToast(message) {
	if (typeof window === 'undefined' || window.innerWidth > 768) return;
	
	// Remove existing toasts
	const existingToast = document.querySelector('.recipe-mobile-toast');
	if (existingToast) {
		existingToast.remove();
	}
	
	// Create toast
	const toast = document.createElement('div');
	toast.className = 'recipe-mobile-toast';
	toast.textContent = message;
	toast.style.cssText = `
		position: fixed;
		bottom: 20px;
		left: 50%;
		transform: translateX(-50%);
		background: rgba(0, 0, 0, 0.8);
		color: white;
		padding: 0.75rem 1.5rem;
		border-radius: 25px;
		z-index: 10000;
		font-size: 0.875rem;
		max-width: 80vw;
		text-align: center;
		pointer-events: none;
		opacity: 0;
		transition: opacity 0.3s ease;
	`;
	
	document.body.appendChild(toast);
	
	// Animate in
	setTimeout(() => {
		toast.style.opacity = '1';
	}, 10);
	
	// Remove after 3 seconds
	setTimeout(() => {
		toast.style.opacity = '0';
		setTimeout(() => {
			if (toast.parentNode) {
				toast.remove();
			}
		}, 300);
	}, 3000);
}

/**
 * Utility Functions
 */
function formatAmount(amount) {
	if (typeof amount !== 'number' || isNaN(amount)) {
		return '0';
	}
	
	if (amount === Math.floor(amount)) {
		return amount.toString();
	}
	
	// Better fraction formatting for mobile
	if (amount % 0.5 === 0) {
		const whole = Math.floor(amount);
		const fraction = amount - whole;
		if (whole > 0 && fraction === 0.5) {
			return `${whole}½`;
		} else if (whole === 0 && fraction === 0.5) {
			return '½';
		}
	}
	
	if (amount % 0.25 === 0) {
		const whole = Math.floor(amount);
		const fraction = amount - whole;
		if (fraction === 0.25) {
			return whole > 0 ? `${whole}¼` : '¼';
		} else if (fraction === 0.75) {
			return whole > 0 ? `${whole}¾` : '¾';
		}
	}
	
	return amount.toFixed(2).replace(/\.?0+$/, '');
}

function updateNutritionalInfo(block, scalingFactor) {
	if (!block || typeof scalingFactor !== 'number') return;
	
	try {
		const nutritionItems = block.querySelectorAll('.nutrition-value');
		if (nutritionItems) {
			nutritionItems.forEach(item => {
				if (!item) return;
				
				const originalValue = parseFloat(item.dataset.originalValue || item.textContent);
				if (isNaN(originalValue)) return;
				
				if (!item.dataset.originalValue) {
					item.dataset.originalValue = originalValue.toString();
				}
				
				const newValue = Math.round(originalValue * scalingFactor);
				
				// Update text content while preserving 'g' suffix if present
				const hasGSuffix = item.textContent.includes('g');
				item.textContent = newValue + (hasGSuffix ? 'g' : '');
			});
		}
	} catch (error) {
		console.error('Error updating nutritional info:', error);
	}
}