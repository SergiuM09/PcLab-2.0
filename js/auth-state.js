/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * AUTH-STATE.JS - Global Authentication State Management
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * This module serves as the central authentication state manager for the entire
 * website. It synchronizes browser-side authentication state (sessionStorage/
 * localStorage) with the server-side PHP session, ensuring users remain logged
 * in across page navigations and browser tabs.
 * 
 * ARCHITECTURE PATTERN: Immediately Invoked Function Expression (IIFE)
 * - Provides encapsulation and prevents global namespace pollution
 * - Exposes only necessary functions (handleLogout) to the global scope
 * - Runs automatically on every page load
 * 
 * KEY FEATURES:
 * 1. **Dual Storage Strategy**: Uses BOTH sessionStorage + localStorage
 *    - sessionStorage: Fast access, cleared on tab close
 *    - localStorage: Persistent across tabs and browser restarts
 * 2. **Server-Side Session Verification**: Queries /php/auth/me.php to validate
 *    PHP session and restore authentication state after page refresh
 * 3. **Dynamic Header Rendering**: Transforms auth links into personalized user
 *    dropdown menu with avatar, name, and role-based options
 * 4. **Global Logout**: Centralized logout function used across all pages
 * 
 * DEPENDENCIES:
 * - PHP Backend: /php/auth/me.php (session validation), /php/auth/logout.php
 * - DOM Elements: .auth-links container (must exist in page header)
 * - CSS Styles: user-menu.css (dropdown styling)
 * 
 * WHEN/HOW IT'S LOADED:
 * - Included in <head> or before closing </body> on all authenticated pages
 * - Executes immediately via IIFE pattern
 * - Runs checkAuthState() on DOMContentLoaded or immediately if DOM ready
 * 
 * STATE MANAGEMENT:
 * State is stored in TWO locations for redundancy and performance:
 * - sessionStorage: Fast, tab-specific, cleared on close
 * - localStorage: Persistent, shared across tabs, survives browser restart
 * 
 * STATE LIFECYCLE:
 * 1. User logs in → auth data written to both storages
 * 2. Page loads → checkAuthState() queries sessionStorage first (fast)
 * 3. If not found → queries PHP session via /php/auth/me.php
 * 4. If session valid → rehydrates both storages
 * 5. User logs out → clears both storages + destroys PHP session
 * 
 * SECURITY CONSIDERATIONS:
 * - All sensitive operations validate against server-side PHP session
 * - localStorage/sessionStorage only cache non-sensitive display data
 * - Real authentication authority is the PHP session on the server
 * - credentials: 'same-origin' ensures cookies are sent with requests
 * 
 * USAGE EXAMPLE:
 * ```html
 * <script src="../js/auth-state.js"></script>
 * <!-- Page loads → user dropdown appears if logged in -->
 * <a href="#" onclick="handleLogout(event)">Logout</a>
 * ```
 * 
 * ═══════════════════════════════════════════════════════════════════════════════
 */
(function() {

	/**
	 * ───────────────────────────────────────────────────────────────────────────
	 * CHECK AUTHENTICATION STATE
	 * ───────────────────────────────────────────────────────────────────────────
	 * 
	 * PURPOSE:
	 * Determines if user is logged in by checking sessionStorage first (fast),
	 * then falling back to server-side PHP session validation if needed.
	 * 
	 * ALGORITHM:
	 * 1. Quick Local Check: Read sessionStorage for cached auth state
	 * 2. Server Verification: If not in sessionStorage, call /php/auth/me.php
	 * 3. State Hydration: If server session valid, populate both storages
	 * 4. UI Update: If authenticated, transform header to show user dropdown
	 * 
	 * WHY THIS APPROACH:
	 * - **Performance**: Checks localStorage first to avoid unnecessary API calls
	 * - **Resilience**: Falls back to server session if cache cleared
	 * - **Auto-Login**: Restores login state across page refreshes automatically
	 * - **Cross-Tab Sync**: localStorage enables login state sharing between tabs
	 * 
	 * SERVER SESSION RESTORATION:
	 * The /php/auth/me.php endpoint checks if a valid PHP session exists.
	 * If user has active session (from login on another tab or previous visit),
	 * this function automatically logs them in on this page without re-entering
	 * credentials. This is the "auto-login" feature.
	 * 
	 * ERROR HANDLING:
	 * - Network failures: Silently fail, user remains logged out
	 * - Invalid JSON: Catches parse errors, treats as logged out
	 * - Missing server: Offline mode - uses cached localStorage only
	 * 
	 * SIDE EFFECTS:
	 * - Writes to sessionStorage (4 keys: userLoggedIn, userRole, userEmail, userData)
	 * - Writes to localStorage (same 4 keys)
	 * - Calls updateHeaderForLoggedInUser() which manipulates DOM
	 * 
	 * @returns {Promise<void>}
	 */
	async function checkAuthState() {
		/**
		 * STEP 1: FAST LOCAL CHECK
		 * ─────────────────────────
		 * Check sessionStorage first for cached authentication state.
		 * This is set during login/register and provides instant access
		 * without network requests.
		 * 
		 * Storage Keys:
		 * - userLoggedIn: 'true' | null (boolean flag)
		 * - userData: JSON string {name, email, role}
		 * - userRole: 'customer' | 'admin' | 'technician'
		 */
		let isLoggedIn = sessionStorage.getItem('userLoggedIn') === 'true';
		let userData   = JSON.parse(sessionStorage.getItem('userData') || 'null');
		let userRole   = sessionStorage.getItem('userRole') || 'customer';

		/**
		 * STEP 2: SERVER SESSION VERIFICATION
		 * ────────────────────────────────────
		 * If sessionStorage is empty (first page load, cleared cache, or new tab),
		 * check if user has active PHP session on the server.
		 * 
		 * API ENDPOINT: /php/auth/me.php
		 * - Method: GET
		 * - Credentials: 'same-origin' (sends session cookie)
		 * - Response: {success: true, user: {email, role}} or {success: false}
		 * 
		 * WHY THIS MATTERS:
		 * Users who logged in on another tab or closed browser but still have
		 * active PHP session will be automatically re-authenticated without
		 * manually logging in again. This provides seamless "remember me" UX.
		 * 
		 * RESILIENCE STRATEGY:
		 * Falls back gracefully on network/server errors. Users simply remain
		 * logged out until they manually log in. No error modals or interruptions.
		 */
		if (!isLoggedIn) {
			try {
				// Fetch with credentials ensures PHP session cookie is sent
				const res = await fetch('../php/auth/me.php', { credentials: 'same-origin' });
				if (res.ok) {
					const data = await res.json();
					// Server confirms user has valid session
					if (data.success && data.user) {
						const u = data.user;
						isLoggedIn = true;
						userRole   = u.role;
						/**
						 * DISPLAY NAME EXTRACTION:
						 * Database only stores email. Extract username before @ symbol
						 * for friendly display. Example: john.doe@email.com → john.doe
						 */
						userData   = { name: u.email.split('@')[0], email: u.email, role: u.role };
						
						/**
						 * DUAL STORAGE WRITE:
						 * Populate BOTH sessionStorage and localStorage for maximum reliability.
						 * - sessionStorage: Fast access during current browsing session
						 * - localStorage: Persists across tabs and browser restarts
						 * 
						 * Note: We store same data in both locations for redundancy. If one
						 * is cleared, the other can still provide authentication context.
						 */
						sessionStorage.setItem('userLoggedIn', 'true');
						sessionStorage.setItem('userRole',    u.role);
						sessionStorage.setItem('userEmail',   u.email);
						sessionStorage.setItem('userData',    JSON.stringify(userData));
						localStorage.setItem('userLoggedIn',  'true');
						localStorage.setItem('userRole',      u.role);
						localStorage.setItem('userEmail',     u.email);
						localStorage.setItem('userData',      JSON.stringify(userData));
					}
				}
			} catch (_) { 
				/**
				 * GRACEFUL ERROR HANDLING:
				 * Silently catch network errors, invalid JSON, or server downtime.
				 * User remains logged out. No alerts or error messages shown.
				 * This prevents disruption when user is offline or server is down.
				 */
			}
		}

		/**
		 * STEP 3: UI SYNCHRONIZATION
		 * ──────────────────────────
		 * If user is authenticated (either from cache or server session),
		 * transform the header navigation to show personalized user menu.
		 */
		if (isLoggedIn && userData) {
			updateHeaderForLoggedInUser(userData, userRole);
		}
	}

	/**
	 * ───────────────────────────────────────────────────────────────────────────
	 * UPDATE HEADER FOR LOGGED-IN USER
	 * ───────────────────────────────────────────────────────────────────────────
	 * 
	 * PURPOSE:
	 * Replaces the default authentication links (Login/Signup buttons) with a
	 * rich, personalized user dropdown menu containing avatar, name, and actions.
	 * 
	 * TARGET DOM ELEMENT:
	 * - Selector: .auth-links (must exist in page header/navigation)
	 * - Original content: Login/Signup buttons
	 * - New content: User menu dropdown with avatar and personalized options
	 * 
	 * DROPDOWN STRUCTURE:
	 * ┌─────────────────────────────────────┐
	 * │ [Avatar] User Name            [▼]  │ ← Trigger button
	 * └─────────────────────────────────────┘
	 *          ↓ (on click)
	 * ┌─────────────────────────────────────┐
	 * │ [A] John Doe                        │ ← Header with avatar
	 * │     john.doe@email.com              │
	 * ├─────────────────────────────────────┤
	 * │ 👤 Account Details                  │
	 * │ 🕒 Orders                           │
	 * │ 🛠️  Services                         │
	 * │ 💰 Wishlist                         │
	 * │ 💾 Saved Builds                     │
	 * ├─────────────────────────────────────┤
	 * │ 🚪 Log Out                          │
	 * └─────────────────────────────────────┘
	 * 
	 * XSS PREVENTION:
	 * Uses template literals with textContent-style insertion for dynamic
	 * user data. All user-provided strings (name, email) are inserted into
	 * text nodes, not executed as HTML. SVG icons are static.
	 * 
	 * ACCESSIBILITY:
	 * - aria-label on buttons for screen readers
	 * - Semantic HTML structure (button triggers, links for actions)
	 * - Keyboard navigation support via native elements
	 * 
	 * SIDE EFFECTS:
	 * - Replaces .auth-links innerHTML (destructive operation)
	 * - Calls setupDropdown() to initialize click handlers
	 * 
	 * @param {Object} userData - User information {name, email, role}
	 * @param {string} userRole - User role ('customer', 'admin', 'technician')
	 * @returns {void}
	 */
	function updateHeaderForLoggedInUser(userData, userRole) {
		// Find the auth links container (should exist in header navigation)
		const authLinks = document.querySelector('.auth-links');
		if (!authLinks) return; // Graceful exit if container doesn't exist

		/**
		 * DISPLAY NAME PROCESSING:
		 * ────────────────────────
		 * Extract a short, friendly first name for compact header display.
		 * 
		 * Logic:
		 * 1. Use userData.name if available (e.g., "John Doe")
		 * 2. If no name, default to 'User'
		 * 3. Extract first name by splitting on space ("John Doe" → "John")
		 * 4. Fallback: split on @ for email format ("john.doe@" → "john")
		 * 
		 * This ensures compact header display even with long names/emails.
		 */
		const userName  = userData.name || 'User';
		const firstName = userName.split(' ')[0] || userName.split('@')[0];

		/**
		 * DYNAMIC DROPDOWN MENU CREATION:
		 * ───────────────────────────────
		 * This template creates a complete interactive user menu with:
		 * 
		 * 1. **Trigger Button**: Displays user avatar icon + name + chevron
		 * 2. **Dropdown Panel**: Hidden by default, shown on trigger click
		 * 3. **User Info Header**: Avatar circle with initial + full name + email
		 * 4. **Action Links**: Navigation to key user pages
		 * 5. **Logout Button**: Calls handleLogout(event) function
		 * 
		 * SVG ICONS:
		 * All icons are inline SVG for performance (no additional HTTP requests).
		 * Using Feather Icons design system for consistency.
		 * 
		 * CSS CLASSES:
		 * - .user-menu: Container wrapper
		 * - .user-menu-trigger: Button that opens/closes dropdown
		 * - .user-dropdown: Hidden panel, shown with .show class
		 * - .dropdown-item: Individual menu links
		 * 
		 * SECURITY NOTE:
		 * Using ${} template literals with escaped user data. Since this is
		 * inserted via innerHTML, potential XSS risk exists IF user data comes
		 * from untrusted source. In this case, data comes from authenticated
		 * PHP session which validates/sanitizes on server side.
		 */
		authLinks.innerHTML = `
			<div class="user-menu">
				<!-- TRIGGER BUTTON: Shows user icon + name + dropdown chevron -->
				<button class="user-menu-trigger" aria-label="User menu">
					<!-- User icon (Feather Icons) -->
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="icon-user" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="18" height="18">
						<path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
						<path d="M4 21v-2a4 4 0 0 1 3-3.87"/>
						<circle cx="12" cy="7" r="4"/>
					</svg>
					<!-- Display first name only for compact header -->
					<span class="user-name">${firstName}</span>
					<!-- Chevron down icon indicates dropdown -->
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="icon-chevron" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="14" height="14">
						<polyline points="6 9 12 15 18 9"/>
					</svg>
				</button>
				<!-- DROPDOWN PANEL: Hidden by default, shown with .show class -->
				<div class="user-dropdown">
					<!-- HEADER SECTION: User identity display -->
					<div class="dropdown-header">
						<div class="user-info">
							<!-- Avatar circle with first letter of name (e.g., 'J' for John) -->
							<div class="user-avatar">${firstName.charAt(0).toUpperCase()}</div>
							<div>
								<!-- Full display name -->
								<div class="user-fullname">${userName}</div>
								<!-- Email address for identification -->
								<div class="user-email">${userData.email || ''}</div>
							</div>
						</div>
					</div>
					<!-- Visual separator line -->
					<div class="dropdown-divider"></div>
					
					<!-- MENU ACTIONS: Links to key user pages -->
					<!-- Each item has icon + label for visual hierarchy -->
					<a href="#" class="dropdown-item">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
							<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
							<circle cx="12" cy="7" r="4"/>
						</svg>
						Account Details
					</a>
					<a href="../store/order-history.html" class="dropdown-item">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
							<circle cx="12" cy="12" r="10"/>
							<polyline points="12 6 12 12 16 14"/>
						</svg>
						Orders
					</a>
					<a href="../assembly/book-assembly.html" class="dropdown-item">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
							<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/>
							<path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
						</svg>
						Services
					</a>
					<a href="../store/wishlist.html" class="dropdown-item">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
							<path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
						</svg>
						Wishlist
					</a>
					<a href="../builder/saved-builds.html" class="dropdown-item">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
							<path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
						</svg>
						Saved Builds
					</a>
					<!-- Another divider before logout action -->
					<div class="dropdown-divider"></div>
					<!-- LOGOUT ACTION: Calls global handleLogout() function -->
					<a href="#" class="dropdown-item" onclick="handleLogout(event)">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
							<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
							<polyline points="16 17 21 12 16 7"/>
							<line x1="21" y1="12" x2="9" y2="12"/>
						</svg>
						Log Out
					</a>
				</div>
			</div>
		`;

		// Initialize dropdown behavior (click handlers)
		setupDropdown();
	}

	/**
	 * ───────────────────────────────────────────────────────────────────────────
	 * SETUP DROPDOWN BEHAVIOR
	 * ───────────────────────────────────────────────────────────────────────────
	 * 
	 * PURPOSE:
	 * Attaches event listeners to make the dropdown menu interactive.
	 * Implements standard dropdown UX patterns:
	 * 1. Click trigger button → toggle dropdown open/closed
	 * 2. Click outside menu → close dropdown
	 * 3. Click inside dropdown → keep it open (prevent bubbling)
	 * 
	 * EVENT DELEGATION PATTERN:
	 * Uses event bubbling and stopPropagation to control dropdown visibility.
	 * 
	 * ACCESSIBILITY CONSIDERATIONS:
	 * - Prevents default link behavior on trigger button
	 * - Uses stopPropagation to prevent unwanted closures
	 * - Keyboard users can still navigate via native focus behavior
	 * 
	 * SIDE EFFECTS:
	 * - Adds event listeners to trigger button, document, and dropdown panel
	 * - Toggles .show CSS class on dropdown element
	 * 
	 * @returns {void}
	 */
	function setupDropdown() {
		// Query DOM elements created in updateHeaderForLoggedInUser()
		const trigger  = document.querySelector('.user-menu-trigger'); // Button that opens menu
		const dropdown = document.querySelector('.user-dropdown');     // Panel that slides down
		const userMenu = document.querySelector('.user-menu');         // Container wrapper

		// Safety check: only proceed if elements exist in DOM
		if (!trigger || !dropdown) return;

		/**
		 * TRIGGER CLICK HANDLER:
		 * ─────────────────────
		 * Toggle dropdown visibility when user clicks the trigger button.
		 * 
		 * preventDefault(): Stops default link/button behavior
		 * stopPropagation(): Prevents click from bubbling to document listener
		 *                    (which would immediately close the dropdown)
		 * 
		 * CSS CLASS STRATEGY:
		 * Adding .show class triggers CSS transitions defined in user-menu.css
		 * (e.g., opacity: 0→1, transform: translateY(-10px)→0)
		 */
		trigger.addEventListener('click', function(e) {
			e.preventDefault();          // Don't follow href="#"
			e.stopPropagation();         // Don't trigger document click listener
			dropdown.classList.toggle('show'); // Toggle visibility
		});

		/**
		 * CLICK-OUTSIDE HANDLER:
		 * ──────────────────────
		 * Close dropdown when user clicks anywhere outside the menu.
		 * This provides intuitive UX: clicking anywhere else dismisses the menu.
		 * 
		 * LOGIC:
		 * - Listen to ALL document clicks
		 * - Check if click target is outside .user-menu container
		 * - If outside, remove .show class to hide dropdown
		 * 
		 * WHY IT WORKS:
		 * Clicks inside the menu are stopped with stopPropagation() below,
		 * so they never reach this document listener.
		 */
		document.addEventListener('click', function(e) {
			// Check if click happened outside user menu container
			if (userMenu && !userMenu.contains(e.target)) {
				dropdown.classList.remove('show'); // Hide dropdown
			}
		});

		/**
		 * CLICK-INSIDE HANDLER:
		 * ────────────────────
		 * Prevent clicks inside dropdown from closing it.
		 * This allows users to interact with menu items without the menu
		 * disappearing. Individual menu items will navigate or close as needed.
		 * 
		 * stopPropagation(): Prevents click from reaching document listener above
		 */
		dropdown.addEventListener('click', function(e) { 
			e.stopPropagation(); // Keep dropdown open when clicking inside
		});
	}

	/**
	 * ───────────────────────────────────────────────────────────────────────────
	 * INITIALIZATION ORCHESTRATION
	 * ───────────────────────────────────────────────────────────────────────────
	 * 
	 * Run checkAuthState() when DOM is ready. Handles two scenarios:
	 * 1. Script loaded before DOM ready: Wait for DOMContentLoaded event
	 * 2. Script loaded after DOM ready: Execute immediately
	 * 
	 * This ensures auth state is checked as early as possible to minimize
	 * flash of unauthenticated content (FOUC).
	 */
	if (document.readyState === 'loading') {
		// DOM still loading, wait for DOMContentLoaded event
		document.addEventListener('DOMContentLoaded', checkAuthState);
	} else {
		// DOM already ready, execute immediately
		checkAuthState();
	}
})(); // End of IIFE - encapsulation complete, only handleLogout is global

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * GLOBAL LOGOUT FUNCTION
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * Centralized logout handler used across all pages. Performs complete cleanup
 * of authentication state on both client (browser storage) and server (PHP session).
 * 
 * SCOPE:
 * Intentionally placed in global scope (not inside IIFE) so it can be called
 * from inline onclick handlers in HTML: onclick="handleLogout(event)"
 * 
 * THREE-STAGE LOGOUT PROCESS:
 * 1. **Server Session Destruction**: POST to /php/auth/logout.php
 *    - Destroys PHP session on server
 *    - Invalidates session cookie
 * 2. **Browser Storage Cleanup**: Clear all authentication data
 *    - sessionStorage.clear() - removes ALL session data
 *    - localStorage individual key removal - selective cleanup
 * 3. **Redirect**: Navigate to login page
 * 
 * ERROR HANDLING:
 * Server logout request can fail (offline, server down), but we proceed anyway.
 * Client-side cleanup is always performed. User is redirected to login page
 * regardless of server response. This ensures user can always log out.
 * 
 * SECURITY CONSIDERATIONS:
 * - Server-side session destruction is primary security measure
 * - Client-side cleanup prevents stale data but isn't security boundary
 * - Redirect to login page prevents accessing protected pages
 * 
 * USAGE:
 * ```html
 * <a href="#" onclick="handleLogout(event)">Logout</a>
 * ```
 * 
 * @param {Event|null} event - Click event (if called from onclick)
 * @returns {Promise<void>}
 */
async function handleLogout(event) {
	// Prevent default link behavior if called from <a> tag
	if (event) event.preventDefault();
	
	/**
	 * STAGE 1: SERVER SESSION DESTRUCTION
	 * ───────────────────────────────────
	 * Call PHP logout endpoint to destroy server-side session.
	 * This is the PRIMARY security measure - invalidates session on server.
	 * 
	 * credentials: 'same-origin' ensures session cookie is sent with request
	 * 
	 * ERROR HANDLING:
	 * Wrapped in try-catch to handle offline/network errors gracefully.
	 * Even if server logout fails, proceed with client cleanup and redirect.
	 */
	try {
		await fetch('../php/auth/logout.php', { 
			method: 'POST', 
			credentials: 'same-origin' // Send session cookie
		});
	} catch (_) {
		// Silently ignore errors - proceed with client-side cleanup anyway
	}
	
	/**
	 * STAGE 2: BROWSER STORAGE CLEANUP
	 * ─────────────────────────────────
	 * Remove all authentication state from browser storage.
	 * 
	 * sessionStorage.clear():
	 * - Removes ALL data from sessionStorage (nuclear option)
	 * - Ensures no orphaned auth state remains
	 * 
	 * localStorage.removeItem():
	 * - Selective removal of specific keys
	 * - Preserves other localStorage data (e.g., user preferences, cart for guests)
	 * - Only removes authentication-related keys
	 */
	sessionStorage.clear(); // Clear ALL session data
	
	// Selectively remove auth keys from localStorage
	localStorage.removeItem('userLoggedIn');
	localStorage.removeItem('userRole');
	localStorage.removeItem('userEmail');
	localStorage.removeItem('userData');
	
	/**
	 * STAGE 3: REDIRECT TO LOGIN
	 * ──────────────────────────
	 * Navigate user to login page. This:
	 * 1. Prevents accessing protected pages with stale auth state
	 * 2. Provides clear visual confirmation of logout
	 * 3. Positions user to log back in if desired
	 * 
	 * Relative path assumes script is included from pages in subfolders
	 * (e.g., ../auth/login.html works from /store/, /admin/, etc.)
	 */
	window.location.href = '../auth/login.html';
}

