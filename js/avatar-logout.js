/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * AVATAR-LOGOUT.JS - Supplementary Logout and Dropdown Handlers
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * Provides additional logout functionality and dropdown interaction handlers
 * for pages that don't use auth-state.js or need alternative logout methods.
 * 
 * RELATIONSHIP TO AUTH-STATE.JS:
 * This module is a FALLBACK/SUPPLEMENT to auth-state.js, not a replacement:
 * - Primary logout: handleLogout() in auth-state.js (server session destruction)
 * - Fallback logout: window.logout() in this file (manual implementation)
 * - Dropdown handlers: Additional click-outside logic for compatibility
 * 
 * WHY THIS FILE EXISTS:
 * Some pages (particularly admin pages) have custom user menu implementations
 * that don't follow the standard .auth-links pattern. This file provides:
 * 1. Global logout() alias for inline onclick handlers
 * 2. Fallback logout logic when auth-state.js not loaded
 * 3. Additional dropdown closing logic for #user-menu (admin pages)
 * 4. Support for #logoutBtn ID-based logout buttons
 * 
 * ARCHITECTURE PATTERN: Immediately Invoked Function Expression (IIFE)
 * - Encapsulates code to prevent global namespace pollution
 * - Exposes only window.logout() function globally
 * - Runs automatically on script load
 * 
 * DEPENDENCIES:
 * - Optional: auth-state.js (prefers its handleLogout if available)
 * - PHP Backend: /php/auth/logout.php
 * - DOM: #user-menu, #logoutBtn, .user-menu-trigger (optional)
 * 
 * WHEN/HOW IT'S LOADED:
 * - Included on admin pages and pages with alternative menu structures
 * - Can coexist with auth-state.js (cooperates, doesn't conflict)
 * - Loaded after auth-state.js if both are present
 * 
 * USAGE EXAMPLE:
 * ```html
 * <script src="../js/auth-state.js"></script>
 * <script src="../js/avatar-logout.js"></script>
 * ...
 * <button onclick="logout()">Sign Out</button>
 * ```
 * 
 * ═══════════════════════════════════════════════════════════════════════════════
 */
(function(){
  /**
   * ───────────────────────────────────────────────────────────────────────────
   * GLOBAL LOGOUT ALIAS
   * ───────────────────────────────────────────────────────────────────────────
   * 
   * PURPOSE:
   * Provides window.logout() function for inline onclick handlers that prefer
   * simpler syntax than handleLogout(event).
   * 
   * DELEGATION STRATEGY:
   * 1. Check if handleLogout() exists (from auth-state.js) - PREFERRED
   * 2. If yes: Delegate to handleLogout() for server session destruction
   * 3. If no: Fallback to manual logout implementation
   * 
   * WHY PREFER handleLogout():
   * - Centralized logout logic (single source of truth)
   * - Consistent behavior across all pages
   * - Properly destroys PHP session on server
   * 
   * FALLBACK BEHAVIOR:
   * If auth-state.js not loaded, this function implements complete logout:
   * 1. Call PHP logout endpoint
   * 2. Clear sessionStorage entirely
   * 3. Remove auth keys from localStorage
   * 4. Redirect to login page
   * 
   * USAGE:
   * ```html
   * <button onclick="logout()">Log Out</button>
   * ```
   */
  window.logout = function() {
    /**
     * DELEGATIONCHECK: Try to use handleLogout from auth-state.js first
     * 
     * typeof handleLogout === 'function' checks if handleLogout exists in
     * global scope (defined by auth-state.js). If present, delegate to it
     * for consistent, centralized logout behavior.
     */
    if (typeof handleLogout === 'function') {
      // PREFERRED PATH: Use centralized logout from auth-state.js
      handleLogout(null); // Pass null since no event object available
    } else {
      /**
       * FALLBACK PATH: Manual logout implementation
       * 
       * This runs when auth-state.js is not loaded on the page.
       * Implements same 3-stage logout process:
       * 1. Server session destruction
       * 2. Browser storage cleanup
       * 3. Redirect to login
       */
      
      // STAGE 1: Destroy server session
      fetch('../php/auth/logout.php', { 
        method: 'POST', 
        credentials: 'same-origin' // Send session cookie
      })
      .finally(function() {
        // STAGE 2: Clear browser storage (runs even if fetch fails)
        sessionStorage.clear(); // Nuclear clear - removes ALL data
        
        // Selective localStorage cleanup (preserve non-auth data)
        ['userLoggedIn','userRole','userEmail','userData'].forEach(function(k){ 
          localStorage.removeItem(k); 
        });
        
        // STAGE 3: Redirect to login
        window.location.href = '../auth/login.html';
      });
    }
  };

  /**
   * ───────────────────────────────────────────────────────────────────────────
   * CLICK-OUTSIDE HANDLER FOR USER DROPDOWN
   * ───────────────────────────────────────────────────────────────────────────
   * 
   * PURPOSE:
   * Provides additional click-outside handling for user dropdown menus,
   * particularly for admin pages that use different DOM structures.
   * 
   * TARGETED ELEMENTS:
   * - #user-menu: Admin page user dropdown (specific ID)
   * - .user-dropdown: Standard dropdown (class-based)
   * - .user-menu-trigger: Button that opens dropdown
   * 
   * COOPERATION WITH AUTH-STATE.JS:
   * This handler coexists with auth-state.js's dropdown handler.
   * Both can run without conflict - removing 'show' class multiple times
   * is safe (idempotent operation).
   * 
   * WHY MULTIPLE HANDLERS:
   * Different pages have different DOM structures. Admin pages may not
   * follow standard .user-menu container pattern, so we check multiple
   * selectors to ensure dropdown closes on click-outside.
   * 
   * LOGIC:
   * - Listen to ALL document clicks
   * - Check if click is outside both dropdown AND trigger button
   * - If outside: Remove 'show' and 'active' classes (hide dropdown)
   */
  document.addEventListener('click', function(e){
    // Try to find dropdown menu (multiple possible selectors for compatibility)
    var menu   = document.getElementById('user-menu') || document.querySelector('.user-dropdown');
    var avatar = document.querySelector('.user-menu-trigger');
    
    /**
     * CLOSE LOGIC:
     * Only close if:
     * 1. Menu exists in DOM
     * 2. Avatar/trigger exists in DOM
     * 3. Click target is NOT inside menu
     * 4. Click target is NOT the avatar/trigger itself
     * 
     * This prevents closing when:
     * - Clicking menu items
     * - Clicking the trigger button (handled by toggle logic)
     */
    if (menu && avatar && !menu.contains(e.target) && !avatar.contains(e.target)) {
      menu.classList.remove('show');   // Standard class from auth-state.js
      menu.classList.remove('active'); // Alternative class from admin pages
    }
  });

  /**
   * ───────────────────────────────────────────────────────────────────────────
   * LOGOUT BUTTON CLICK HANDLER (ID-based)
   * ───────────────────────────────────────────────────────────────────────────
   * 
   * PURPOSE:
   * Handles logout for buttons with id="logoutBtn" commonly used in
   * dynamically-generated admin menus.
   * 
   * WHY EVENT DELEGATION:
   * Admin pages often build user menus dynamically after page load.
   * Direct event listener on #logoutBtn would fail if button doesn't
   * exist yet. Event delegation on document ensures handler works
   * for dynamically-added buttons.
   * 
   * SELECTOR STRATEGY:
   * Uses e.target.closest('#logoutBtn') to catch clicks on:
   * - The button itself
   * - Child elements inside button (icons, text spans)
   * 
   * PREVENTDEFAULT:
   * Stops default link/button behavior before calling logout.
   * 
   * USAGE:
   * ```html
   * <button id="logoutBtn">
   *   <i class="icon"></i>
   *   <span>Log Out</span>
   * </button>
   * ```
   */
  document.addEventListener('click', function(e) {
    // Check if click is on #logoutBtn or inside it
    if (e.target && (e.target.id === 'logoutBtn' || e.target.closest('#logoutBtn'))) {
      e.preventDefault(); // Stop default action
      window.logout();   // Call global logout function defined above
    }
  });
})(); // End of IIFE

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * SUMMARY: AVATAR-LOGOUT.JS DESIGN PHILOSOPHY
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * This file embodies the principle of GRACEFUL DEGRADATION and PROGRESSIVE
 * ENHANCEMENT. It cooperates with auth-state.js when available, but works
 * independently when needed.
 * 
 * KEY DESIGN PATTERNS:
 * 1. **Feature Detection**: Checks for handleLogout before calling
 * 2. **Fallback Implementation**: Full logout logic if auth-state.js missing
 * 3. **Multiple Selectors**: Supports various DOM structures (admin vs public)
 * 4. **Event Delegation**: Works with dynamically-added elements
 * 5. **Idempotent Operations**: Safe to run multiple handlers simultaneously
 * 
 * WHY NOT CONSOLIDATE INTO AUTH-STATE.JS:
 * - Admin pages have different DOM structures
 * - Some pages need simpler logout() function name
 * - Allows modular loading (include only what you need)
 * - Separate concerns: auth-state.js = state management, this = logout actions
 * 
 * ═══════════════════════════════════════════════════════════════════════════
 */


