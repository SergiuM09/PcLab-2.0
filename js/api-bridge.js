/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * API-BRIDGE.JS - Storage Abstraction Layer
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * This module provides a unified API for cart, wishlist, orders, and builds that
 * automatically routes to either localStorage (guests) or PostgreSQL database
 * (authenticated users). This abstraction enables seamless guest browsing with
 * automatic data migration upon login.
 * 
 * ARCHITECTURE PATTERN: Adapter Pattern
 * - Single consistent API (CartAPI, WishlistAPI, etc.)
 * - Multiple backends (localStorage for guests, PHP/PostgreSQL for users)
 * - Runtime selection based on authentication state
 * - Zero changes required in consuming code
 * 
 * KEY ARCHITECTURAL DECISION:
 * Why abstract localStorage behind an API instead of accessing directly?
 * 
 * 1. **Progressive Enhancement**: Guests can browse/shop without accounts
 * 2. **Seamless Migration**: Login automatically moves localStorage data to database
 * 3. **Consistent Interface**: Pages use same code regardless of auth state
 * 4. **Future-Proof**: Easy to change backend without touching consumers
 * 5. **Testing**: Can mock APIs without touching localStorage directly
 * 
 * EXPOSED GLOBAL APIs:
 * - CartAPI: Shopping cart operations (get, add, update, remove, clear)
 * - WishlistAPI: Wishlist management (get, add, remove)
 * - OrderAPI: Order placement and history (place, history)
 * - BuildAPI: PC build configurations (list, save, remove)
 * 
 * DEPENDENCIES:
 * - PHP Backend: /php/cart/, /php/wishlist/, /php/orders/, /php/builds/
 * - auth-state.js: Provides authentication state (optional dependency)
 * - Browser APIs: localStorage, fetch
 * 
 * WHEN/HOW IT'S LOADED:
 * Include BEFORE page-specific scripts that use cart/wishlist:
 * ```html
 * <script src="../js/auth-state.js"></script>
 * <script src="../js/api-bridge.js"></script>
 * <script src="./cart-page.js"></script>
 * ```
 * 
 * GUEST VS AUTHENTICATED FLOW:
 * 
 * GUEST USER:
 * 1. Browse products → Add to cart → Stored in localStorage
 * 2. Cart persists across page refreshes (same browser)
 * 3. No server communication needed
 * 4. Data lost if localStorage cleared or different browser
 * 
 * AUTHENTICATED USER:
 * 1. Browse products → Add to cart → Stored in PostgreSQL
 * 2. Cart synced across all devices/browsers
 * 3. Data persists forever (until user deletes)
 * 4. All operations hit PHP API endpoints
 * 
 * MIGRATION STRATEGY (Future Enhancement):
 * When guest logs in, migration script should:
 * 1. Read cart/wishlist from localStorage
 * 2. Bulk insert into user's database records
 * 3. Clear localStorage (now redundant)
 * 4. Reload page to show database data
 * 
 * SECURITY CONSIDERATIONS:
 * - localStorage is client-side: Guests can manipulate prices/quantities
 * - Server validates ALL data on checkout (prices, product IDs, stock)
 * - Never trust localStorage data for order total calculations
 * - Database is authoritative source for authenticated users
 * 
 * ═══════════════════════════════════════════════════════════════════════════════
 */

/**
 * ───────────────────────────────────────────────────────────────────────────────
 * HELPER FUNCTIONS
 * ───────────────────────────────────────────────────────────────────────────────
 */

/**
 * CHECK AUTHENTICATION STATE
 * 
 * Determines if user is logged in by checking both sessionStorage and localStorage.
 * 
 * WHY CHECK BOTH:
 * - sessionStorage: Set by auth-state.js, fast access, tab-specific
 * - localStorage: Backup source, persists across tabs and browser restarts
 * 
 * RETURNS:
 * - true: User is authenticated → route requests to PHP API
 * - false: Guest user → route requests to localStorage
 * 
 * @returns {boolean} True if user is authenticated
 */
const _isAuthenticated = () =>
    sessionStorage.getItem('userLoggedIn') === 'true' ||
    localStorage.getItem('userLoggedIn')  === 'true';

/**
 * DYNAMIC ROOT PATH CALCULATION
 * ───────────────────────────────────────────────────────────────────────────────
 * 
 * PURPOSE:
 * Calculate relative path to website root based on current page depth.
 * This enables api-bridge.js to work from any folder level without hardcoding paths.
 * 
 * PROBLEM BEING SOLVED:
 * Pages exist at different depths:
 * - Root level: /index.html → needs "php/cart/"
 * - One level: /store/cart.html → needs "../php/cart/"
 * - Two levels: /admin/orders/view.html → needs "../../php/cart/"
 * 
 * ALGORITHM:
 * 1. Get current pathname: /Site22.02.2026/store/cart.html
 * 2. Split by slash: ['', 'Site22.02.2026', 'store', 'cart.html']
 * 3. Calculate depth: total parts - 3 (subtract '', site folder, filename)
 * 4. Generate ../ for each depth level
 * 
 * EXAMPLES:
 * - /Site22.02.2026/index.html → depth=0 → "./"
 * - /Site22.02.2026/store/cart.html → depth=1 → "../"
 * - /Site22.02.2026/admin/orders/view.html → depth=2 → "../../"
 * 
 * WHY THIS APPROACH:
 * - Zero configuration required
 * - Works from any page automatically
 * - No hardcoded absolute paths
 * - Resilient to folder restructuring
 * 
 * @type {string} Relative path to root (e.g., "./", "../", "../../")
 */
const _root = (() => {
    const parts = location.pathname.replace(/\\/g, '/').split('/');
    // parts[0] = '', parts[1] = 'Site09.01.26', rest = folders/file
    const depth = parts.length - 3; // subtract root + site-folder + filename
    return depth <= 0 ? './' : '../'.repeat(depth);
})();

/**
 * UNIFIED API REQUEST HELPER
 * ───────────────────────────────────────────────────────────────────────────────
 * 
 * PURPOSE:
 * Centralized function for making authenticated API requests to PHP backend.
 * Handles common concerns: path resolution, headers, body serialization, errors.
 * 
 * REQUEST CONFIGURATION:
 * - Method: GET (default), POST, PUT, DELETE
 * - Credentials: 'same-origin' (sends session cookie for authentication)
 * - Content-Type: 'application/json' (if body provided)
 * - Body: Auto-serialized to JSON
 * 
 * ERROR HANDLING:
 * - Network errors: Thrown as exceptions
 * - HTTP errors (4xx, 5xx): Thrown with message from response body
 * - Malformed JSON: Thrown by fetch/json parser
 * 
 * USAGE EXAMPLE:
 * ```javascript
 * const data = await _api('php/cart/index.php', 'POST', { product_id: 1, quantity: 2 });
 * // Returns: {success: true, data: {...}}
 * ```
 * 
 * @param {string} path - API endpoint path relative to root (e.g., 'php/cart/index.php')
 * @param {string} method - HTTP method (GET, POST, PUT, DELETE)
 * @param {Object|null} body - Request payload (auto-serialized to JSON)
 * @returns {Promise<Object>} Parsed JSON response from server
 * @throws {Error} If request fails or returns non-2xx status
 */
async function _api(path, method = 'GET', body = null) {
    // Build fetch options
    const opts = { 
        method,                           // GET/POST/PUT/DELETE
        credentials: 'same-origin',        // Send session cookie for PHP authentication
        headers: {}                        // Initialize headers object
    };
    
    // Add JSON body if provided
    if (body) {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(body);  // Serialize object to JSON string
    }
    
    // Make request with dynamically calculated root path
    const res  = await fetch(_root + path, opts);
    
    // Parse JSON response
    const data = await res.json();
    
    // Throw descriptive error if request failed
    if (!res.ok) throw new Error(data.message || `HTTP ${res.status}`);
    
    return data;
}

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * CART API - Shopping Cart Management
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * Manages shopping cart items with automatic backend selection.
 * 
 * STORAGE STRATEGY:
 * - Guests: localStorage['cart'] = JSON array of {id, quantity}
 * - Authenticated: PostgreSQL cart table via /php/cart/index.php
 * 
 * DATA FORMAT:
 * localStorage (minimal): [{id: 1, quantity: 2}, ...]
 * Database (enriched): [{product_id, product_name, unit_price, quantity, image}, ...]
 * 
 * NORMALIZATION:
 * Database responses are transformed to match the format pages expect,
 * ensuring consistent data structure regardless of backend.
 * 
 * EXPOSED METHODS:
 * - get(): Retrieve all cart items
 * - add(productId, quantity): Add item or increment quantity
 * - update(productId, quantity): Set specific quantity
 * - remove(productId): Delete item from cart
 * - clear(): Empty entire cart
 */
window.CartAPI = {
    /**
     * GET ALL CART ITEMS
     * ───────────────────────────────────────────────────────────────────────────
     * 
     * Retrieves complete shopping cart with product details.
     * 
     * GUEST MODE:
     * - Reads from localStorage['cart']
     * - Returns minimal data: {id, quantity}
     * - Product details fetched separately by consuming pages
     * 
     * AUTHENTICATED MODE:
     * - Calls GET /php/cart/index.php
     * - Returns enriched data: {id, name, price, quantity, image}
     * - Response: {success: true, data: {items: [...], subtotal, total}}
     * 
     * DATA NORMALIZATION:
     * Database uses product_id, localStorage uses id - we normalize to 'id'
     * for consistent access patterns across pages.
     * 
     * @returns {Promise<Array>} Array of cart items
     */
    async get() {
        // GUEST: Read from localStorage
        if (!_isAuthenticated()) {
            return JSON.parse(localStorage.getItem('cart') || '[]');
        }
        
        // AUTHENTICATED: Fetch from database
        const data = await _api('php/cart/index.php');
        
        // Normalize response format to match localStorage structure
        // Transform: product_id → id, unit_price → price (consistent naming)
        return (data.data?.items || []).map(i => ({
            id:       i.product_id,
            name:     i.product_name,
            price:    i.unit_price,
            quantity: i.quantity,
            image:    i.product_image,
        }));
    },

    /**
     * ADD ITEM TO CART
     * ───────────────────────────────────────────────────────────────────────────
     * 
     * Adds product to cart or increments quantity if already exists.
     * 
     * GUEST MODE:
     * - Find existing item in localStorage cart array
     * - If found: Increment quantity
     * - If not found: Push new {id, quantity} object
     * - Save updated array back to localStorage
     * 
     * AUTHENTICATED MODE:
     * - POST to /php/cart/index.php with {product_id, quantity}
     * - Server handles duplicate detection and quantity increment
     * - Server validates product exists and is in stock
     * 
     * INCREMENT BEHAVIOR:
     * Guest: cart[0].quantity = cart[0].quantity + quantity (additive)
     * Server: Handles increment logic internally
     * 
     * @param {number|string} productId - Product ID to add
     * @param {number} quantity - Quantity to add (default: 1)
     * @returns {Promise<Array>} Updated cart items array
     */
    async add(productId, quantity = 1) {
        // GUEST: Manual cart management in localStorage
        if (!_isAuthenticated()) {
            const cart = JSON.parse(localStorage.getItem('cart') || '[]');
            const idx  = cart.findIndex(i => i.id == productId); // Find existing item
            
            if (idx >= 0) {
                // Item exists: Increment quantity (additive behavior)
                cart[idx].quantity = (cart[idx].quantity || 1) + quantity;
            } else {
                // New item: Add to cart with initial quantity
                cart.push({ id: productId, quantity });
            }
            
            // Persist updated cart
            localStorage.setItem('cart', JSON.stringify(cart));
            return cart;
        }
        
        // AUTHENTICATED: Server handles logic
        const data = await _api('php/cart/index.php', 'POST', { 
            product_id: productId, 
            quantity 
        });
        return (data.data?.items || []);
    },

    /**
     * UPDATE ITEM QUANTITY
     * ───────────────────────────────────────────────────────────────────────────
     * 
     * Sets absolute quantity for specific cart item (not additive).
     * 
     * DIFFERENCE FROM add():
     * - add(): Increments existing quantity (additive)
     * - update(): Sets exact quantity (replacement)
     * 
     * USE CASES:
     * - User manually changes quantity in cart page input field
     * - Quantity dropdowns ("Change to 5")
     * - Bulk operations
     * 
     * GUEST MODE:
     * - Find item in localStorage cart
     * - Replace quantity with new value
     * - Save updated cart
     * 
     * AUTHENTICATED MODE:
     * - PUT to /php/cart/index.php with {product_id, quantity}
     * - Server validates quantity > 0 and <= stock
     * 
     * EDGE CASE:
     * If quantity = 0, should this delete the item? Currently leaves it.
     * Consider using remove() for deletions instead.
     * 
     * @param {number|string} productId - Product ID to update
     * @param {number} quantity - New absolute quantity
     * @returns {Promise<Array>} Updated cart items array
     */
    async update(productId, quantity) {
        // GUEST: Direct quantity replacement
        if (!_isAuthenticated()) {
            const cart = JSON.parse(localStorage.getItem('cart') || '[]');
            const item = cart.find(i => i.id == productId);
            if (item) item.quantity = quantity; // Set absolute value
            localStorage.setItem('cart', JSON.stringify(cart));
            return cart;
        }
        
        // AUTHENTICATED: Server update
        const data = await _api('php/cart/index.php', 'PUT', { 
            product_id: productId, 
            quantity 
        });
        return (data.data?.items || []);
    },

    async remove(productId) {
        // GUEST: Filter out item
        if (!_isAuthenticated()) {
            let cart = JSON.parse(localStorage.getItem('cart') || '[]');
            cart = cart.filter(i => i.id != productId); // Remove matching item
            localStorage.setItem('cart', JSON.stringify(cart));
            return cart;
        }
        
        // AUTHENTICATED: Server deletion
        const data = await _api('php/cart/index.php', 'DELETE', { 
            product_id: productId 
        });
        return (data.data?.items || []);
    },

    /**
     * CLEAR ENTIRE CART
     * ───────────────────────────────────────────────────────────────────────────
     * 
     * Removes all items from cart (nuclear option).
     * 
     * USE CASES:
     * - After successful checkout (cart → order)
     * - "Clear Cart" button
     * - Session timeout cleanup
     * - Account deletion
     * 
     * GUEST MODE:
     * - Delete 'cart' key from localStorage entirely
     * - Equivalent to localStorage.removeItem('cart')
     * 
     * AUTHENTICATED MODE:
     * - DELETE to /php/cart/index.php without product_id (deletes all)
     * - Server removes all cart_item records for current user
     * 
     * CHECKOUT INTEGRATION:
     * Typically called after order confirmed:
     * ```javascript
     * await OrderAPI.place(cartItems, total);
     * await CartAPI.clear(); // Empty cart after order
     * ```
     * 
     * @returns {Promise<Array>} Empty cart array []
     */
    async clear() {
        // GUEST: Delete localStorage key
        if (!_isAuthenticated()) {
            localStorage.removeItem('cart'); // Complete removal
            return [];
        }
        
        // AUTHENTICATED: Server clears all items
        const data = await _api('php/cart/index.php', 'DELETE');
        return [];
    },
};

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * WISHLIST API - Product Wishlist Management
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * Manages user's wishlist (saved products for later consideration).
 * 
 * STORAGE STRATEGY:
 * - Guests: localStorage['wishlist'] = JSON array of {id}
 * - Authenticated: PostgreSQL wishlist_items table via /php/wishlist/index.php
 * 
 * DATA FORMAT:
 * localStorage (minimal): [{id: 1}, {id: 5}, ...]
 * Database (enriched): [{product_id, product_name, product_price, product_image}, ...]
 * 
 * DIFFERENCE FROM CART:
 * - Cart: Has quantities, intended for purchase
 * - Wishlist: No quantities, intended for future reference
 * 
 * EXPOSED METHODS:
 * - get(): Retrieve all wishlist items
 * - add(productId): Add item to wishlist
 * - remove(productId): Remove item from wishlist
 */
window.WishlistAPI = {
    /**
     * GET ALL WISHLIST ITEMS
     * 
     * @returns {Promise<Array>} Array of wishlist items
     */
    async get() {
        // GUEST: Read from localStorage
        if (!_isAuthenticated()) {
            return JSON.parse(localStorage.getItem('wishlist') || '[]');
        }
        
        // AUTHENTICATED: Fetch from database
        const data = await _api('php/wishlist/index.php');
        
        // Normalize: product_id → id for consistency
        return (data.data || []).map(i => ({
            id:    i.product_id,
            name:  i.product_name,
            price: i.product_price,
            image: i.product_image,
        }));
    },

    /**
     * ADD ITEM TO WISHLIST
     * 
     * Prevents duplicates - each product can only appear once in wishlist.
     * 
     * @param {number|string} productId - Product ID to add
     * @returns {Promise<Array>} Updated wishlist array
     */
    async add(productId) {
        // GUEST: Manual duplicate prevention
        if (!_isAuthenticated()) {
            const list = JSON.parse(localStorage.getItem('wishlist') || '[]');
            // Only add if not already present
            if (!list.find(i => i.id == productId)) { 
                list.push({ id: productId }); 
            }
            localStorage.setItem('wishlist', JSON.stringify(list));
            return list;
        }
        
        // AUTHENTICATED: Server handles duplicates (database unique constraint)
        const data = await _api('php/wishlist/index.php', 'POST', { 
            product_id: productId 
        });
        return (data.data || []);
    },

    /**
     * REMOVE ITEM FROM WISHLIST
     * 
     * @param {number|string} productId - Product ID to remove
     * @returns {Promise<Array>} Updated wishlist array
     */
    async remove(productId) {
        // GUEST: Filter out item
        if (!_isAuthenticated()) {
            let list = JSON.parse(localStorage.getItem('wishlist') || '[]');
            list = list.filter(i => i.id != productId);
            localStorage.setItem('wishlist', JSON.stringify(list));
            return list;
        }
        
        // AUTHENTICATED: Server deletion
        const data = await _api('php/wishlist/index.php', 'DELETE', { 
            product_id: productId 
        });
        return (data.data || []);
    },
};

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * ORDER API - Order Placement and History
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * Handles order creation (checkout) and order history retrieval.
 * 
 * STORAGE STRATEGY:
 * - Guests: localStorage['storeOrders'] = JSON array of order objects
 * - Authenticated: PostgreSQL orders + order_items tables
 * 
 * GUEST LIMITATIONS:
 * Guest orders are NOT real orders - they're simulations for demo purposes.
 * Real checkout would require authentication first.
 * 
 * EXPOSED METHODS:
 * - place(items, total): Create new order from cart
 * - history(): Retrieve all past orders
 */
window.OrderAPI = {
    /**
     * PLACE NEW ORDER
     * 
     * Creates order record from cart items. This is the checkout action.
     * 
     * @param {Array} items - Cart items [{id, quantity, price, name}, ...]
     * @param {number} total - Order total amount
     * @returns {Promise<Object>} Created order object
     */
    async place(items, total) {
        // GUEST: Simulate order in localStorage (not a real order!)
        if (!_isAuthenticated()) {
            const orders = JSON.parse(localStorage.getItem('storeOrders') || '[]');
            const order  = { 
                id: Date.now(),                      // Fake ID (timestamp)
                items, 
                total, 
                status: 'pending',                   // Always pending for guests
                created_at: new Date().toISOString() 
            };
            orders.unshift(order); // Add to beginning (newest first)
            localStorage.setItem('storeOrders', JSON.stringify(orders));
            return order;
        }
        
        // AUTHENTICATED: Real order creation via database
        const data = await _api('php/orders/place.php', 'POST', { 
            items,  // [{product_id, quantity, unit_price}, ...]
            total   // Validated on server against actual product prices
        });
        return data.data; // {order_id, order_number, status, created_at, ...}
    },

    /**
     * GET ORDER HISTORY
     * 
     * Retrieves all past orders for current user.
     * 
     * @returns {Promise<Array>} Array of order objects
     */
    async history() {
        // GUEST: Read simulated orders from localStorage
        if (!_isAuthenticated()) {
            return JSON.parse(localStorage.getItem('storeOrders') || '[]');
        }
        
        // AUTHENTICATED: Fetch real order history from database
        const data = await _api('php/orders/history.php');
        return data.data || []; // [{order_id, total, status, created_at, items: [...]}, ...]
    },
};

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * BUILD API - PC Build Configuration Management
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * Manages saved PC build configurations from the PC Builder tool.
 * Users can save multiple build configurations and revisit them later.
 * 
 * STORAGE STRATEGY:
 * - Guests: localStorage['savedBuilds'] = JSON array of build objects
 * - Authenticated: PostgreSQL pc_builds + pc_build_items tables
 * 
 * DATA STRUCTURE:
 * {
 *   id: number,
 *   name: string,                    // User-provided build name
 *   items: [{category, product}, ...], // Motherboard, CPU, GPU, etc.
 *   created_at: ISO timestamp
 * }
 * 
 * USE CASE:
 * User spends time selecting compatible components in PC Builder, saves
 * configuration with name "Gaming PC 2026", comes back later to purchase
 * or modify the build.
 * 
 * EXPOSED METHODS:
 * - list(): Get all saved builds
 * - save(name, items): Save new build configuration
 * - remove(buildId): Delete saved build
 */
window.BuildAPI = {
    /**
     * LIST ALL SAVED BUILDS
     * 
     * @returns {Promise<Array>} Array of saved build objects
     */
    async list() {
        // GUEST: Read from localStorage
        if (!_isAuthenticated()) {
            return JSON.parse(localStorage.getItem('savedBuilds') || '[]');
        }
        
        // AUTHENTICATED: Fetch from database
        const data = await _api('php/builds/index.php');
        return data.data || []; // [{build_id, name, created_at, items: [...]}, ...]
    },

    /**
     * SAVE NEW BUILD
     * 
     * @param {string} name - User-provided name for the build
     * @param {Array} items - Build components [{category, product_id, product_name}, ...]
     * @returns {Promise<Object>} Created build object
     */
    async save(name, items) {
        // GUEST: Store in localStorage
        if (!_isAuthenticated()) {
            const builds = JSON.parse(localStorage.getItem('savedBuilds') || '[]');
            const build  = { 
                id: Date.now(),                      // Fake ID (timestamp)
                name, 
                items, 
                created_at: new Date().toISOString() 
            };
            builds.unshift(build); // Newest first
            localStorage.setItem('savedBuilds', JSON.stringify(builds));
            return build;
        }
        
        // AUTHENTICATED: Save to database
        const data = await _api('php/builds/index.php', 'POST', { 
            name,  // Build name
            items  // Component list
        });
        return data.data; // {build_id, name, created_at, ...}
    },

    /**
     * REMOVE SAVED BUILD
     * 
     * @param {number|string} buildId - Build ID to delete
     * @returns {Promise<Array>} Updated builds array (without deleted build)
     */
    async remove(buildId) {
        // GUEST: Filter out build from localStorage
        if (!_isAuthenticated()) {
            let builds = JSON.parse(localStorage.getItem('savedBuilds') || '[]');
            builds = builds.filter(b => b.id != buildId);
            localStorage.setItem('savedBuilds', JSON.stringify(builds));
            return builds;
        }
        
        // AUTHENTICATED: Server deletion
        const data = await _api('php/builds/index.php', 'DELETE', { 
            build_id: buildId 
        });
        return data.data;
    },
};

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * SUMMARY: API BRIDGE ARCHITECTURE
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * This module demonstrates the Adapter Pattern - providing a consistent interface
 * to multiple backends. The key insight: pages don't care WHERE data is stored,
 * they just call CartAPI.get() and get results.
 * 
 * BENEFITS OF THIS APPROACH:
 * 1. **Progressive Enhancement**: Works for guests, better for authenticated users
 * 2. **Testability**: Can mock APIs without touching localStorage
 * 3. **Maintainability**: Change backend without touching 50+ pages
 * 4. **Type Safety**: Could add TypeScript for better IDE autocomplete
 * 5. **Future-Proof**: Easy to add Redis caching, API versioning, webhooks
 * 
 * MIGRATION PATH (Guest → Authenticated):
 * When guest logs in, run this migration script:
 * ```javascript
 * async function migrateGuestData() {
 *   const cart = JSON.parse(localStorage.getItem('cart') || '[]');
 *   const wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
 *   const builds = JSON.parse(localStorage.getItem('savedBuilds') || '[]');
 *   
 *   // Migrate cart items
 *   for (const item of cart) {
 *     await CartAPI.add(item.id, item.quantity);
 *   }
 *   
 *   // Migrate wishlist items
 *   for (const item of wishlist) {
 *     await WishlistAPI.add(item.id);
 *   }
 *   
 *   // Migrate saved builds
 *   for (const build of builds) {
 *     await BuildAPI.save(build.name, build.items);
 *   }
 *   
 *   // Clear localStorage after successful migration
 *   localStorage.removeItem('cart');
 *   localStorage.removeItem('wishlist');
 *   localStorage.removeItem('savedBuilds');
 * }
 * ```
 * 
 * PERFORMANCE CONSIDERATIONS:
 * - localStorage: Synchronous, ~5MB limit, instant access
 * - Database: Asynchronous, unlimited, network latency (~50-200ms)
 * - Consider caching database responses in sessionStorage for repeat reads
 * 
 * SECURITY REMINDERS:
 * - Guest data in localStorage can be manipulated by client
 * - Always validate prices/stock on server during checkout
 * - Use PostgreSQL row-level security for authenticated users
 * - Never trust client-side totals - recalculate on server
 * 
 * ═══════════════════════════════════════════════════════════════════════════════
 */
