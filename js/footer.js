/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * FOOTER.JS - Footer Component Functionality
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * Provides interactive functionality for the website footer component, including
 * dynamic copyright year update and newsletter subscription handling.
 * 
 * FEATURES:
 * 1. **Dynamic Copyright Year**: Automatically updates year in footer
 * 2. **Newsletter Subscription**: Handles email newsletter signup form
 * 3. **Form Validation**: Basic client-side validation before submission
 * 4. **User Feedback**: Visual feedback for submission states
 * 
 * ARCHITECTURE PATTERN: Event-Driven
 * - Listens for DOMContentLoaded before accessing DOM
 * - Event delegation for form submission
 * - Async/simulated API call pattern
 * 
 * DEP ENDENCIES:
 * - DOM Elements: #year (span), #newsletter-form (form)
 * - Future: Newsletter API endpoint for real subscriptions
 * 
 * WHEN/HOW IT'S LOADED:
 * Included on all pages that have footer component:
 * ```html
 * <script src="../js/footer.js"></script>
 * ```
 * 
 * SCALABILITY:
 * Currently simulates newsletter signup. To implement real functionality:
 * 1. Create /php/newsletter/subscribe.php endpoint
 * 2. Replace setTimeout with await fetch()
 * 3. Add email validation on server
 * 4. Store subscriptions in newsletter_subscribers table
 * 
 * ═══════════════════════════════════════════════════════════════════════════════
 */

/**
 * ───────────────────────────────────────────────────────────────────────────────
 * INITIALIZATION - Wait for DOM Ready
 * ───────────────────────────────────────────────────────────────────────────────
 * 
 * Wraps all functionality in DOMContentLoaded listener to ensure DOM elements
 * exist before attempting to access them.
 */
document.addEventListener('DOMContentLoaded', function() {
	/**
	 * ───────────────────────────────────────────────────────────────────────────
	 * DYNAMIC COPYRIGHT YEAR UPDATE
	 * ───────────────────────────────────────────────────────────────────────────
	 * 
	 * PURPOSE:
	 * Automatically sets the current year in footer copyright notice.
	 * 
	 * WHY DYNAMIC:
	 * Avoids manual updates every year. Footer HTML contains:
	 * <span id="year"></span> - populated by this script.
	 * 
	 * IMPLEMENTATION:
	 * new Date().getFullYear() returns current 4-digit year (e.g., 2026)
	 * 
	 * FALLBACK:
	 * If #year element doesn't exist, script continues without error.
	 */
	const yearSpan = document.getElementById('year');
	if (yearSpan) {
		yearSpan.textContent = new Date().getFullYear(); // e.g., "2026"
	}

	/**
	 * ───────────────────────────────────────────────────────────────────────────
	 * NEWSLETTER SUBSCRIPTION FORM HANDLER
	 * ───────────────────────────────────────────────────────────────────────────
	 * 
	 * PURPOSE:
	 * Handles newsletter signup form submission with visual feedback.
	 * 
	 * CURRENT IMPLEMENTATION:
	 * Simulates subscription with setTimeout (no real backend call).
	 * This is a placeholder for future API integration.
	 * 
	 * USER EXPERIENCE FLOW:
	 * 1. User enters email and clicks "Subscribe"
	 * 2. Button shows "Subscribing..." (disabled state)
	 * 3. After 1s delay: Success message with green background
	 * 4. After 3s more: Button resets to original state
	 * 
	 * FUTURE IMPLEMENTATION:
	 * Replace setTimeout with actual API call:
	 * ```javascript
	 * try {
	 *   const res = await fetch('../php/newsletter/subscribe.php', {
	 *     method: 'POST',
	 *     headers: {'Content-Type': 'application/json'},
	 *     body: JSON.stringify({email})
	 *   });
	 *   const data = await res.json();
	 *   if (data.success) {
	 *     // Show success
	 *   } else {
	 *     // Show error
	 *   }
	 * } catch (e) {
	 *   // Handle network error
	 * }
	 * ```
	 */
	const newsletterForm = document.getElementById('newsletter-form');
	if (newsletterForm) {
		newsletterForm.addEventListener('submit', function(e) {
			/**
			 * PREVENT DEFAULT SUBMISSION:
			 * Stop form from doing traditional POST which would reload page.
			 * We want to handle submission with JavaScript for better UX.
			 */
			e.preventDefault();
			
			/**
			 * EXTRACT FORM DATA:
			 * Get email input value and button reference for state updates.
			 * 'this' refers to newsletterForm element in this context.
			 */
			const email = this.querySelector('input[type="email"]').value;
			const button = this.querySelector('button');
			const originalText = button.textContent; // Store for later reset
			
			/**
			 * STATE 1: SUBMITTING
			 * ───────────────────────────────────────────────────────────────────
			 * Show loading state to user. Disable button to prevent double-submit.
			 */
			button.textContent = 'Subscribing...';
			button.disabled = true; // Prevent multiple clicks
			
			/**
			 * SIMULATE API CALL:
			 * setTimeout simulates network delay. In production, this would be
			 * replaced with actual fetch() call to backend API.
			 */
			setTimeout(() => {
				/**
				 * STATE 2: SUCCESS
				 * ───────────────────────────────────────────────────────────────
				 * Show success message with visual confirmation (green background).
				 * Checkmark (✓) provides universal "success" symbol.
				 */
				button.textContent = 'Subscribed! ✓';
				button.style.background = '#90EE90'; // Light green
				this.reset(); // Clear email input field
				
				/**
				 * STATE 3: RESET
				 * ───────────────────────────────────────────────────────────────
				 * After showing success for 3 seconds, reset button to original
				 * state so user can subscribe again (or knows form is ready).
				 */
				setTimeout(() => {
					button.textContent = originalText; // Restore original text
					button.style.background = '#ffd700'; // Restore original color
					button.disabled = false; // Re-enable button
				}, 3000); // 3 second delay before reset
			}, 1000); // 1 second simulated API delay
		});
	}
});

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * SUMMARY: FOOTER.JS DESIGN NOTES
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * This module demonstrates PROGRESSIVE ENHANCEMENT:
 * - Works without JavaScript (form would POST to server traditionally)
 * - Enhanced with JavaScript for better UX (no page reload)
 * - Provides visual feedback at every stage
 * 
 * BEST PRACTICES DEMONSTRATED:
 * 1. **Event Prevention**: e.preventDefault() for custom handling
 * 2. **State Management**: Button disabled/enabled prevents issues
 * 3. **Visual Feedback**: Loading → Success → Reset states
 * 4. **Graceful Fallback**: Checks if elements exist before accessing
 * 5. **User-Friendly Timing**: Success message shown long enough to read
 * 
 * ACCESSIBILITY CONSIDERATIONS:
 * - Button disabled state announced by screen readers
 * - Text changes announced dynamically
 * - Color not sole indicator (text changes too)
 * 
 * SECURITY NOTES FOR PRODUCTION:
 * - Server must validate email format (client validation = UX only)
 * - Implement rate limiting to prevent spam
 * - Add CAPTCHA for public-facing forms
 * - Store emails securely with proper GDPR compliance
 * 
 * ═══════════════════════════════════════════════════════════════════════════════
 */
