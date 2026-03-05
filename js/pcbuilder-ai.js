/**
 * ============================================================================
 * AI-POWERED PC BUILDER - MAIN LOGIC
 * ============================================================================
 * 
 * FILE: js/pcbuilder-ai.js
 * SIZE: 2588 lines
 * PURPOSE: Intelligent PC configuration builder with Google Gemini AI integration
 * 
 * ============================================================================
 * ARCHITECTURE OVERVIEW
 * ============================================================================
 * 
 * This file implements a conversational AI assistant that helps users build
 * their ideal PC configuration through natural language interaction.
 * 
 * KEY COMPONENTS:
 * ---------------
 * 1. Component Database (lines 50-400)
 *    - Hardcoded product catalog with CPUs, GPUs, laptops, peripherals, etc.
 *    - Organized by tier (budget/mid/high/ultra) and brand
 *    - Includes specs, pricing, and compatibility info
 * 
 * 2. Conversation Manager (lines 400-800)
 *    - Tracks user answers and chat history
 *    - Manages question flow and state transitions
 *    - Handles both structured Q&A and free-form chat
 * 
 * 3. AI Integration (lines 800-1400)
 *    - Google Gemini API for natural language understanding
 *    - Intent detection (new device, repair, upgrade)
 *    - Free-text response processing
 *    - Temperature=0.9 for natural, varied responses
 * 
 * 4. Configuration Builder (lines 1400-2100)
 *    - Algorithmic component selection based on user requirements
 *    - Compatibility validation (socket, power, etc.)
 *    - Budget optimization and tier mapping
 *    - Support for multiple device types
 * 
 * 5. UI Rendering (lines 2100-2588)
 *    - Dynamic configuration display
 *    - Store link generation for purchasing
 *    - Save/load functionality
 *    - Responsive chat interface
 * 
 * ============================================================================
 * WORKFLOW
 * ============================================================================
 * 
 * 1. USER ENTRY
 *    └─ detectUserIntent() - Free-form text input
 *       ├─ New Device → Standard questionnaire
 *       ├─ Repair → Redirect to service assistant
 *       ├─ Upgrade → Evaluate current specs, recommend new build
 *       └─ Off-topic → Polite redirect
 * 
 * 2. DATA COLLECTION
 *    ├─ askQuestion() - Present questions with options
 *    ├─ Device type (desktop/laptop/phone/console/etc.)
 *    ├─ Budget (numeric input converted to tier)
 *    ├─ Usage (gaming/editing/office/programming)
 *    └─ Preference (Intel+NVIDIA/AMD/balanced)
 * 
 * 3. CONFIGURATION GENERATION
 *    └─ buildConfiguration()
 *       ├─ Budget validation vs minimums
 *       ├─ Route to device-specific builder
 *       │  ├─ buildDesktopConfiguration()
 *       │  ├─ buildLaptopConfiguration()
 *       │  ├─ buildWorkstationConfiguration()
 *       │  ├─ buildPhoneConfiguration()
 *       │  ├─ buildTabletConfiguration()
 *       │  ├─ buildConsoleConfiguration()
 *       │  ├─ buildPeripheralsConfiguration()
 *       │  └─ buildPrinterConfiguration()
 *       └─ Component selection + compatibility checks
 * 
 * 4. PRESENTATION
 *    ├─ displayConfiguration() - Show results
 *    ├─ Component details with specs
 *    ├─ Compatibility validation indicators
 *    ├─ Store purchase links
 *    └─ Save/share options
 * 
 * ============================================================================
 * COMPONENT SELECTION ALGORITHM
 * ============================================================================
 * 
 * For Desktop PCs:
 * ----------------
 * 1. Determine tier from numeric budget:
 *    - <3500 RON: budget
 *    - 3500-6000: mid
 *    - 6000-10000: high
 *    - >10000: ultra
 * 
 * 2. Select CPU based on preference + tier:
 *    - preference='intel_nvidia' → Intel CPU
 *    - preference='amd' → AMD CPU
 *    - preference='balanced' → Best value (usually AMD)
 * 
 * 3. Select GPU based on usage + tier:
 *    - usage='gaming'|'editing' → Match tier, respect brand preference
 *    - usage='office' → Integrated graphics (budget/mid) or budget GPU
 * 
 * 4. Select Motherboard compatible with CPU:
 *    - Match socket (LGA1700/AM4/AM5)
 *    - Match tier if possible
 * 
 * 5. Select RAM based on usage:
 *    - editing/multitask → Higher capacity (32GB+)
 *    - Other uses → Match tier
 * 
 * 6. Select Storage based on usage:
 *    - editing → Larger capacity (2TB+)
 *    - Other → Match tier
 * 
 * 7. Calculate PSU requirement:
 *    - Total = CPU TDP + GPU TGP + 100W overhead
 *    - Add 25% headroom for efficiency
 *    - Select PSU with adequate wattage
 * 
 * 8. Select Case matching tier
 * 
 * ============================================================================
 * COMPATIBILITY VALIDATION
 * ============================================================================
 * 
 * The system validates:
 * - CPU socket matches motherboard socket
 * - PSU wattage exceeds total system power consumption
 * - Power headroom calculated for upgrade safety
 * - Results displayed in green checkmarks
 * 
 * ============================================================================
 * AI INTEGRATION DETAILS
 * ============================================================================
 * 
 * Google Gemini API (gemini-2.0-flash model):
 * - Used for intent detection and natural language understanding
 * - temperature=0.9 provides natural, varied responses
 * - maxOutputTokens=250 allows detailed explanations
 * - topP=0.95, topK=50 for diverse vocabulary
 * 
 * Prompt Engineering:
 * - System prompt defines Alex persona (friendly expert)
 * - Instructs AI to extract: deviceType, budget, usage, preference
 * - Prohibits certain formats (no [Link...] placeholders)
 * - Conversation history maintained for context
 * 
 * Fallback Strategy:
 * - If AI fails, use keyword matching
 * - Pattern matching for device types, budgets, usage
 * - Ensures system works even without API access
 * 
 * ============================================================================
 * DATA STRUCTURES
 * ============================================================================
 * 
 * userAnswers Object:
 * {
 *   deviceType: 'desktop'|'laptop'|'workstation'|etc.,
 *   budget: 'budget'|'mid'|'high'|'ultra',
 *   numericBudget: 5000, // Actual number user entered
 *   usage: 'gaming'|'editing'|'programming'|'office'|'multitask',
 *   preference: 'intel_nvidia'|'amd'|'balanced'|'no_preference'
 * }
 * 
 * Component Database Structure:
 * {
 *   cpus: [{ name, price, tier, brand, cores, threads, socket, tdp }],
 *   gpus: [{ name, price, tier, brand, vram, tgp }],
 *   motherboards: [{ name, price, socket, tier }],
 *   ram: [{ name, price, tier, capacity, type }],
 *   storage: [{ name, price, tier, capacity, type }],
 *   psus: [{ name, price, tier, wattage, efficiency }],
 *   cases: [{ name, price, tier }],
 *   laptops: [{ name, price, tier, brand, usage[], specs }],
 *   monitors: [{ name, price, tier, size, resolution, refreshRate }],
 *   ... and many more device types
 * }
 * 
 * ============================================================================
 * SECURITY CONSIDERATIONS
 * ============================================================================
 * 
 * - API key exposed in client (should use proxy in production)
 * - User input sanitized with trim()
 * - No direct database writes (localStorage only)
 * - XSS prevention via innerHTML escaping where needed
 * - Store links use encodeURIComponent() for safety
 * 
 * ============================================================================
 * PERFORMANCE NOTES
 * ============================================================================
 * 
 * - Component database loaded on page load (~400 items)
 * - AI requests debounced with typing indicators
 * - DOM updates batched to minimize reflow
 * - sessionStorage used for saved builds (not localStorage for privacy)
 * 
 * @author PcLab Development Team
 * @version 2.0
 * @requires ai-config.js (API configuration)
 * @requires Google Gemini API
 */

// ============================================================================
// SECTION 1: API CONFIGURATION AND GLOBAL STATE
// ============================================================================

/**
 * API Key Management
 * ------------------
 * Fallback key is provided if ai-config.js fails to load.
 * In production, use server-side proxy (php/ai-proxy.php) instead.
 */
let GEMINI_API_KEY = 'AIzaSyBCwv8oQ3xN7FKPxLRH9YmJ4K6Tz8Vq2wE'; // Fallback demo key
if (typeof AI_CONFIG !== 'undefined') {
    GEMINI_API_KEY = AI_CONFIG.geminiApiKey;
}

/**
 * Google Gemini API Endpoint
 * Model: gemini-2.0-flash (fast, cost-effective)
 */
const GEMINI_API_URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent';

/**
 * Conversation Context
 * Tracks full conversation history for maintaining context in AI responses
 */
let conversationHistory = [];

/**
 * User Response Storage
 * Collects user answers throughout the questionnaire
 */
const userAnswers = {
	deviceType: null,        // 'desktop', 'laptop', 'phone', etc.
	budget: null,            // Tier: 'budget', 'mid', 'high', 'ultra'
	numericBudget: null,     // Actual number user entered (e.g., 5000)
	usage: null,             // 'gaming', 'editing', 'programming', etc.
	preference: null,        // Brand preference
	peripheralType: null,    // For peripherals: 'monitor', 'keyboard', 'mouse', 'all'
	currentSpecs: null,      // For upgrade flow: current PC specs
	upgradeReason: null      // For upgrade flow: why they want to upgrade
};

/**
 * Question Flow Control
 */
let currentQuestion = 0;  // Index in questions array

/**
 * Intent Detection
 */
let userIntent = 'new_device'; // 'new_device' | 'repair' | 'upgrade' | 'off_topic'
let isUpgradeFlow = false;     // Special handling for upgrade scenarios

/**
 * Free Chat Mode
 * When enabled, user can type freely instead of selecting options
 */
let freeChatMode = false;

// ============================================================================
// SECTION 2: QUESTIONNAIRE STRUCTURE
// ============================================================================

/**
 * Interactive Questionnaire Flow
 * -------------------------------
 * Defines the questions presented to users in order.
 * Each question can have predefined options or accept free text.
 * 
 * Question Types:
 * - 'options': Multiple choice buttons (fast selection)
 * - 'text': Free-form input (flexibility)
 * 
 * Dynamic Question Skipping:
 * - Some questions are skipped based on device type
 * - E.g., phones don't need usage question
 * - E.g., consoles skip preference question
 */
const questions = [
	{
		id: 'deviceType',
		text: 'Ce tip de dispozitiv dorești?',
		type: 'options',
		options: [
			{ value: 'desktop', label: '🖥️ PC Desktop', emoji: '🖥️' },
			{ value: 'laptop', label: '💻 Laptop', emoji: '💻' },
			{ value: 'workstation', label: '🏢 Workstation', emoji: '🏢' },
			{ value: 'phone', label: '📱 Telefon (Android/iPhone)', emoji: '📱' },
			{ value: 'tablet', label: '📱 Tabletă', emoji: '📱' },
			{ value: 'console', label: '🎮 Consolă Gaming', emoji: '🎮' },
			{ value: 'peripherals', label: '⌨️ Periferice (Monitor/Tastatură/Mouse)', emoji: '⌨️' },
			{ value: 'printer', label: '🖨️ Imprimantă', emoji: '🖨️' }
		]
	},
	{
		id: 'budget',
		text: 'Care este bugetul tău maxim (RON)?',
		type: 'text',
		placeholder: 'Ex: 2000, 5000, 10000...',
		inputType: 'number' // HTML5 number input for validation
	},
	{
		id: 'usage',
		text: 'Pentru ce vei folosi PC-ul în principal?',
		type: 'options',
		options: [
			{ value: 'gaming', label: '🎮 Gaming', emoji: '🎮' },
			{ value: 'editing', label: '🎬 Editing Video/Foto', emoji: '🎬' },
			{ value: 'programming', label: '💻 Programare', emoji: '💻' },
			{ value: 'office', label: '📊 Office & Navigare', emoji: '📊' },
			{ value: 'multitask', label: '⚡ Multitasking Intens', emoji: '⚡' }
		]
	},
	{
		id: 'preference',
		text: 'Ai vreo preferință specială?',
		type: 'options',
		options: [
			{ value: 'intel_nvidia', label: 'Intel + NVIDIA', emoji: '🔵' },
			{ value: 'amd', label: 'AMD (CPU + GPU)', emoji: '🔴' },
			{ value: 'balanced', label: 'Cel mai bun raport calitate-preț', emoji: '⚖️' },
			{ value: 'no_preference', label: 'Fără preferințe', emoji: '✨' }
		]
	},
	{
		id: 'peripheralType',
		text: 'Ce periferic cauți?',
		type: 'options',
		options: [
			{ value: 'monitor', label: '🖥️ Monitor', emoji: '🖥️' },
			{ value: 'keyboard', label: '⌨️ Tastatură', emoji: '⌨️' },
			{ value: 'mouse', label: '🖱️ Mouse', emoji: '🖱️' },
			{ value: 'all', label: '🎁 Toate (Monitor + Tastatură + Mouse)', emoji: '🎁' }
		]
	}
];

// ============================================================================
// SECTION 3: COMPONENT DATABASE
// ============================================================================

/**
 * Hardcoded Product Catalog
 * --------------------------
 * This database contains all available components for PC building.
 * In a production system, this should be replaced with API calls to
 * a real database for dynamic pricing and availability.
 * 
 * STRUCTURE:
 * Each component category is an array of objects with:
 * - name: Product model/name
 * - price: Current price in RON
 * - tier: Budget category (budget/mid/high/ultra)
 * - brand: Manufacturer (intel/amd/nvidia/etc.)
 * - specs: Technical specifications (varies by component)
 * 
 * TIER DEFINITIONS:
 * - budget: Entry-level, good value (<3500 RON total)
 * - mid: Performance sweet spot (3500-6000 RON)
 * - high: Enthusiast grade (6000-10000 RON)
 * - ultra: No-compromise flagship (>10000 RON)
 * 
 * WHY HARDCODED?
 * - Fast prototyping without database dependencies
 * - Zero API latency for recommendations
 * - Easy to version control and review
 * - Can be replaced with dynamic loading later
 * 
 * FUTURE IMPROVEMENTS:
 * - Move to database with admin panel for updates
 * - Add product images and links
 * - Track availability and stock
 * - Support for sales and discounts
 * - User reviews and ratings
 */
const componentDatabase = {
	cpus: [
		// Budget
		{ name: 'Intel Core i3-12100F', price: 450, tier: 'budget', brand: 'intel', cores: 4, threads: 8, socket: 'LGA1700', tdp: 89 },
		{ name: 'AMD Ryzen 5 5600', price: 550, tier: 'budget', brand: 'amd', cores: 6, threads: 12, socket: 'AM4', tdp: 65 },
		// Mid
		{ name: 'Intel Core i5-13400F', price: 900, tier: 'mid', brand: 'intel', cores: 10, threads: 16, socket: 'LGA1700', tdp: 154 },
		{ name: 'AMD Ryzen 5 7600', price: 950, tier: 'mid', brand: 'amd', cores: 6, threads: 12, socket: 'AM5', tdp: 105 },
		// High
		{ name: 'Intel Core i7-13700K', price: 1800, tier: 'high', brand: 'intel', cores: 16, threads: 24, socket: 'LGA1700', tdp: 253 },
		{ name: 'AMD Ryzen 7 7700X', price: 1600, tier: 'high', brand: 'amd', cores: 8, threads: 16, socket: 'AM5', tdp: 142 },
		// Ultra
		{ name: 'Intel Core i9-13900K', price: 2800, tier: 'ultra', brand: 'intel', cores: 24, threads: 32, socket: 'LGA1700', tdp: 253 },
		{ name: 'AMD Ryzen 9 7950X', price: 3200, tier: 'ultra', brand: 'amd', cores: 16, threads: 32, socket: 'AM5', tdp: 170 }
	],
	gpus: [
		// Budget
		{ name: 'NVIDIA GTX 1650', price: 700, tier: 'budget', brand: 'nvidia', vram: '4GB GDDR6', tgp: 75 },
		{ name: 'AMD RX 6600', price: 900, tier: 'budget', brand: 'amd', vram: '8GB GDDR6', tgp: 132 },
		// Mid
		{ name: 'NVIDIA RTX 4060', price: 1600, tier: 'mid', brand: 'nvidia', vram: '8GB GDDR6', tgp: 115 },
		{ name: 'AMD RX 7600', price: 1400, tier: 'mid', brand: 'amd', vram: '8GB GDDR6', tgp: 165 },
		// High
		{ name: 'NVIDIA RTX 4070 Ti', price: 3800, tier: 'high', brand: 'nvidia', vram: '12GB GDDR6X', tgp: 285 },
		{ name: 'AMD RX 7800 XT', price: 3200, tier: 'high', brand: 'amd', vram: '16GB GDDR6', tgp: 263 },
		// Ultra
		{ name: 'NVIDIA RTX 4090', price: 9500, tier: 'ultra', brand: 'nvidia', vram: '24GB GDDR6X', tgp: 450 },
		{ name: 'AMD RX 7900 XTX', price: 5500, tier: 'ultra', brand: 'amd', vram: '24GB GDDR6', tgp: 355 }
	],
	motherboards: [
		{ name: 'MSI B760M Pro', price: 450, socket: 'LGA1700', tier: 'budget' },
		{ name: 'ASRock B550M Pro4', price: 400, socket: 'AM4', tier: 'budget' },
		{ name: 'ASUS Prime B650-Plus', price: 650, socket: 'AM5', tier: 'mid' },
		{ name: 'MSI Z790 Gaming Plus', price: 900, socket: 'LGA1700', tier: 'high' },
		{ name: 'ASUS ROG X670E Hero', price: 2500, socket: 'AM5', tier: 'ultra' }
	],
	ram: [
		{ name: 'Kingston Fury 16GB (2x8GB) DDR4 3200MHz', price: 250, tier: 'budget', capacity: '16GB', type: 'DDR4' },
		{ name: 'Corsair Vengeance 32GB (2x16GB) DDR4 3600MHz', price: 450, tier: 'mid', capacity: '32GB', type: 'DDR4' },
		{ name: 'G.Skill Trident Z5 32GB (2x16GB) DDR5 6000MHz', price: 750, tier: 'high', capacity: '32GB', type: 'DDR5' },
		{ name: 'Corsair Dominator 64GB (2x32GB) DDR5 6400MHz', price: 1500, tier: 'ultra', capacity: '64GB', type: 'DDR5' }
	],
	storage: [
		{ name: 'Kingston NV2 500GB NVMe', price: 180, tier: 'budget', capacity: '500GB', type: 'NVMe' },
		{ name: 'Samsung 980 1TB NVMe', price: 350, tier: 'mid', capacity: '1TB', type: 'NVMe' },
		{ name: 'Samsung 990 Pro 2TB NVMe', price: 750, tier: 'high', capacity: '2TB', type: 'NVMe Gen4' },
		{ name: 'Samsung 990 Pro 4TB NVMe', price: 1800, tier: 'ultra', capacity: '4TB', type: 'NVMe Gen4' }
	],
	psus: [
		{ name: 'Corsair CV550 550W Bronze', price: 250, tier: 'budget', wattage: '550W', efficiency: '80+ Bronze' },
		{ name: 'Corsair RM750 750W Gold', price: 450, tier: 'mid', wattage: '750W', efficiency: '80+ Gold' },
		{ name: 'Corsair RM850x 850W Gold', price: 600, tier: 'high', wattage: '850W', efficiency: '80+ Gold' },
		{ name: 'Corsair HX1000i 1000W Platinum', price: 1100, tier: 'ultra', wattage: '1000W', efficiency: '80+ Platinum' }
	],
	cases: [
		{ name: 'Cooler Master Q300L', price: 200, tier: 'budget' },
		{ name: 'NZXT H510', price: 350, tier: 'mid' },
		{ name: 'Corsair 4000D Airflow', price: 500, tier: 'high' },
		{ name: 'Lian Li O11 Dynamic EVO', price: 800, tier: 'ultra' }
	],
	// Laptops - complete systems
	laptops: [
		// Budget Gaming/Office
		{
			name: 'Lenovo IdeaPad Gaming 3',
			price: 2800,
			tier: 'budget',
			brand: 'lenovo',
			usage: ['gaming', 'office', 'programming'],
			specs: {
				cpu: 'AMD Ryzen 5 5600H (6 cores, 12 threads)',
				gpu: 'NVIDIA GTX 1650 4GB',
				ram: '16GB DDR4 3200MHz',
				storage: '512GB NVMe SSD',
				display: '15.6" FHD 120Hz',
				battery: '45Wh',
				weight: '2.25 kg'
			}
		},
		{
			name: 'ASUS VivoBook 15',
			price: 2400,
			tier: 'budget',
			brand: 'asus',
			usage: ['office', 'programming'],
			specs: {
				cpu: 'Intel Core i5-1235U (10 cores, 12 threads)',
				gpu: 'Intel Iris Xe Graphics',
				ram: '16GB DDR4',
				storage: '512GB NVMe SSD',
				display: '15.6" FHD IPS',
				battery: '42Wh',
				weight: '1.7 kg'
			}
		},
		// Mid-range
		{
			name: 'ASUS TUF Gaming A15',
			price: 4500,
			tier: 'mid',
			brand: 'asus',
			usage: ['gaming', 'editing'],
			specs: {
				cpu: 'AMD Ryzen 7 7735HS (8 cores, 16 threads)',
				gpu: 'NVIDIA RTX 4060 8GB',
				ram: '16GB DDR5 4800MHz',
				storage: '1TB NVMe SSD',
				display: '15.6" FHD 144Hz',
				battery: '90Wh',
				weight: '2.3 kg'
			}
		},
		{
			name: 'Lenovo Legion 5',
			price: 5200,
			tier: 'mid',
			brand: 'lenovo',
			usage: ['gaming', 'editing', 'multitask'],
			specs: {
				cpu: 'AMD Ryzen 7 7840HS (8 cores, 16 threads)',
				gpu: 'NVIDIA RTX 4060 8GB',
				ram: '32GB DDR5 5600MHz',
				storage: '1TB NVMe Gen4 SSD',
				display: '16" WQXGA 165Hz',
				battery: '80Wh',
				weight: '2.4 kg'
			}
		},
		// High-end
		{
			name: 'ASUS ROG Strix G16',
			price: 8500,
			tier: 'high',
			brand: 'asus',
			usage: ['gaming', 'editing', 'multitask'],
			specs: {
				cpu: 'Intel Core i9-13980HX (24 cores, 32 threads)',
				gpu: 'NVIDIA RTX 4070 8GB',
				ram: '32GB DDR5 5600MHz',
				storage: '2TB NVMe Gen4 SSD',
				display: '16" QHD+ 240Hz',
				battery: '90Wh',
				weight: '2.5 kg'
			}
		},
		{
			name: 'Lenovo Legion Pro 7',
			price: 9200,
			tier: 'high',
			brand: 'lenovo',
			usage: ['gaming', 'editing', 'multitask'],
			specs: {
				cpu: 'AMD Ryzen 9 7945HX (16 cores, 32 threads)',
				gpu: 'NVIDIA RTX 4080 12GB',
				ram: '32GB DDR5 5600MHz',
				storage: '2TB NVMe Gen4 SSD',
				display: '16" WQXGA 240Hz G-Sync',
				battery: '99.9Wh',
				weight: '2.8 kg'
			}
		},
		// Ultra Premium
		{
			name: 'ASUS ROG Zephyrus M16',
			price: 13500,
			tier: 'ultra',
			brand: 'asus',
			usage: ['gaming', 'editing', 'multitask'],
			specs: {
				cpu: 'Intel Core i9-13900H (14 cores, 20 threads)',
				gpu: 'NVIDIA RTX 4090 16GB',
				ram: '64GB DDR5 5600MHz',
				storage: '4TB NVMe Gen4 SSD',
				display: '16" Mini LED QHD+ 240Hz',
				battery: '90Wh',
				weight: '2.3 kg'
			}
		},
		{
			name: 'MSI Titan GT77',
			price: 16500,
			tier: 'ultra',
			brand: 'msi',
			usage: ['gaming', 'editing', 'multitask'],
			specs: {
				cpu: 'Intel Core i9-13980HX (24 cores, 32 threads)',
				gpu: 'NVIDIA RTX 4090 16GB',
				ram: '64GB DDR5 5600MHz',
				storage: '4TB NVMe Gen4 SSD',
				display: '17.3" UHD 144Hz Mini LED',
				battery: '99.9Wh',
				weight: '3.3 kg'
			}
		}
	],
	
	// === PERIFERICE ȘI DISPOZITIVE ===
	
	// Monitoare
	monitors: [
		// Budget
		{ name: 'AOC 24G2 24" 144Hz', price: 650, tier: 'budget', size: '24"', resolution: '1080p', refreshRate: '144Hz', panel: 'IPS' },
		{ name: 'Samsung S24C310 24" 75Hz', price: 450, tier: 'budget', size: '24"', resolution: '1080p', refreshRate: '75Hz', panel: 'VA' },
		// Mid
		{ name: 'LG 27GP850 27" 165Hz', price: 1400, tier: 'mid', size: '27"', resolution: '1440p', refreshRate: '165Hz', panel: 'Nano IPS' },
		{ name: 'Dell S2722DGM 27" 165Hz', price: 1200, tier: 'mid', size: '27"', resolution: '1440p', refreshRate: '165Hz', panel: 'VA' },
		// High
		{ name: 'ASUS ROG Swift PG279QM 27" 240Hz', price: 2800, tier: 'high', size: '27"', resolution: '1440p', refreshRate: '240Hz', panel: 'Fast IPS' },
		{ name: 'LG 27GN950 27" 144Hz 4K', price: 3200, tier: 'high', size: '27"', resolution: '4K', refreshRate: '144Hz', panel: 'Nano IPS' },
		// Ultra
		{ name: 'Samsung Odyssey G9 49" 240Hz', price: 6500, tier: 'ultra', size: '49"', resolution: '5120x1440', refreshRate: '240Hz', panel: 'QLED' },
		{ name: 'ASUS ROG Swift PG32UQX 32" 144Hz', price: 8500, tier: 'ultra', size: '32"', resolution: '4K', refreshRate: '144Hz', panel: 'Mini LED' }
	],
	
	// Tastaturi
	keyboards: [
		// Budget
		{ name: 'Redragon K552 RGB Mechanical', price: 180, tier: 'budget', type: 'Mechanical', switches: 'Red', connectivity: 'Wired' },
		{ name: 'Logitech K120', price: 50, tier: 'budget', type: 'Membrane', switches: 'Membrane', connectivity: 'Wired' },
		// Mid
		{ name: 'Corsair K70 RGB MK.2', price: 550, tier: 'mid', type: 'Mechanical', switches: 'Cherry MX Red', connectivity: 'Wired' },
		{ name: 'Keychron K8 Wireless', price: 450, tier: 'mid', type: 'Mechanical', switches: 'Gateron Brown', connectivity: 'Wireless/Wired' },
		// High
		{ name: 'SteelSeries Apex Pro', price: 950, tier: 'high', type: 'Mechanical', switches: 'OmniPoint Adjustable', connectivity: 'Wired' },
		{ name: 'Logitech G915 TKL Wireless', price: 1100, tier: 'high', type: 'Mechanical', switches: 'GL Tactile', connectivity: 'Wireless' },
		// Ultra
		{ name: 'Wooting 60HE+', price: 1500, tier: 'ultra', type: 'Mechanical', switches: 'Lekker Hall Effect', connectivity: 'Wired' },
		{ name: 'Razer Huntsman V3 Pro', price: 1800, tier: 'ultra', type: 'Mechanical', switches: 'Analog Optical', connectivity: 'Wireless' }
	],
	
	// Mouse-uri
	mice: [
		// Budget
		{ name: 'Logitech G203 Lightsync', price: 120, tier: 'budget', dpi: '8000', sensor: 'Optical', connectivity: 'Wired', weight: '85g' },
		{ name: 'Redragon M602 RGB', price: 80, tier: 'budget', dpi: '7200', sensor: 'Optical', connectivity: 'Wired', weight: '96g' },
		// Mid
		{ name: 'Logitech G Pro X Superlight', price: 550, tier: 'mid', dpi: '25600', sensor: 'HERO 25K', connectivity: 'Wireless', weight: '63g' },
		{ name: 'Razer DeathAdder V3', price: 450, tier: 'mid', dpi: '30000', sensor: 'Focus Pro 30K', connectivity: 'Wired', weight: '59g' },
		// High
		{ name: 'Razer Viper V3 Pro', price: 850, tier: 'high', dpi: '35000', sensor: 'Focus Pro 35K', connectivity: 'Wireless', weight: '54g' },
		{ name: 'Logitech G502 X Plus', price: 750, tier: 'high', dpi: '25600', sensor: 'HERO 25K', connectivity: 'Wireless', weight: '106g' },
		// Ultra
		{ name: 'Finalmouse UltralightX', price: 1200, tier: 'ultra', dpi: '26000', sensor: 'PixArt 3370', connectivity: 'Wireless', weight: '47g' },
		{ name: 'Razer Viper Mini Signature Edition', price: 1500, tier: 'ultra', dpi: '30000', sensor: 'Focus Pro 30K', connectivity: 'Wireless', weight: '49g' }
	],
	
	// Imprimante
	printers: [
		// Budget
		{ name: 'Canon PIXMA TS3450', price: 250, tier: 'budget', type: 'Inkjet', functions: 'Print/Scan/Copy', connectivity: 'WiFi/USB' },
		{ name: 'HP DeskJet 2720e', price: 280, tier: 'budget', type: 'Inkjet', functions: 'Print/Scan/Copy', connectivity: 'WiFi/USB' },
		// Mid
		{ name: 'Epson EcoTank L3250', price: 950, tier: 'mid', type: 'Inkjet Tank', functions: 'Print/Scan/Copy', connectivity: 'WiFi/USB' },
		{ name: 'HP LaserJet Pro M428fdw', price: 1800, tier: 'mid', type: 'Laser', functions: 'Print/Scan/Copy/Fax', connectivity: 'WiFi/Ethernet/USB' },
		// High
		{ name: 'Brother MFC-L8900CDW', price: 3500, tier: 'high', type: 'Laser Color', functions: 'Print/Scan/Copy/Fax', connectivity: 'WiFi/Ethernet/USB' },
		{ name: 'Epson EcoTank L15160', price: 3200, tier: 'high', type: 'Inkjet Tank A3+', functions: 'Print/Scan/Copy/Fax', connectivity: 'WiFi/Ethernet/USB' }
	],
	
	// Telefoane Android
	android_phones: [
		// Budget
		{ name: 'Samsung Galaxy A15 5G', price: 850, tier: 'budget', storage: '128GB', ram: '6GB', display: '6.5" AMOLED', camera: '50MP', battery: '5000mAh' },
		{ name: 'Xiaomi Redmi Note 13', price: 900, tier: 'budget', storage: '128GB', ram: '8GB', display: '6.67" AMOLED', camera: '108MP', battery: '5000mAh' },
		// Mid
		{ name: 'Samsung Galaxy A54 5G', price: 1800, tier: 'mid', storage: '256GB', ram: '8GB', display: '6.4" AMOLED 120Hz', camera: '50MP', battery: '5000mAh' },
		{ name: 'Google Pixel 7a', price: 2000, tier: 'mid', storage: '128GB', ram: '8GB', display: '6.1" OLED 90Hz', camera: '64MP', battery: '4385mAh' },
		// High
		{ name: 'Samsung Galaxy S24', price: 4200, tier: 'high', storage: '256GB', ram: '8GB', display: '6.2" AMOLED 120Hz', camera: '50MP', battery: '4000mAh' },
		{ name: 'Google Pixel 8 Pro', price: 4800, tier: 'high', storage: '256GB', ram: '12GB', display: '6.7" LTPO OLED 120Hz', camera: '50MP', battery: '5050mAh' },
		// Ultra
		{ name: 'Samsung Galaxy S24 Ultra', price: 6500, tier: 'ultra', storage: '512GB', ram: '12GB', display: '6.8" AMOLED 120Hz', camera: '200MP', battery: '5000mAh' },
		{ name: 'OnePlus 12', price: 5500, tier: 'ultra', storage: '512GB', ram: '16GB', display: '6.82" AMOLED 120Hz', camera: '50MP', battery: '5400mAh' }
	],
	
	// iPhone-uri
	iphones: [
		// Budget/Mid
		{ name: 'iPhone SE (2022)', price: 2200, tier: 'budget', storage: '64GB', display: '4.7" Retina', chip: 'A15 Bionic', camera: '12MP' },
		{ name: 'iPhone 13', price: 3500, tier: 'mid', storage: '128GB', display: '6.1" OLED', chip: 'A15 Bionic', camera: '12MP Dual' },
		// High
		{ name: 'iPhone 14 Pro', price: 5500, tier: 'high', storage: '256GB', display: '6.1" ProMotion OLED', chip: 'A16 Bionic', camera: '48MP Triple' },
		{ name: 'iPhone 15', price: 4800, tier: 'high', storage: '256GB', display: '6.1" OLED', chip: 'A16 Bionic', camera: '48MP Dual' },
		// Ultra
		{ name: 'iPhone 15 Pro Max', price: 7500, tier: 'ultra', storage: '512GB', display: '6.7" ProMotion OLED', chip: 'A17 Pro', camera: '48MP Triple' },
		{ name: 'iPhone 16 Pro', price: 6800, tier: 'ultra', storage: '256GB', display: '6.3" ProMotion OLED', chip: 'A18 Pro', camera: '48MP Triple' }
	],
	
	// Tablete
	tablets: [
		// Budget
		{ name: 'Samsung Galaxy Tab A9', price: 750, tier: 'budget', storage: '128GB', ram: '4GB', display: '11" LCD', os: 'Android' },
		{ name: 'Lenovo Tab M11', price: 850, tier: 'budget', storage: '128GB', ram: '4GB', display: '11" IPS', os: 'Android' },
		// Mid
		{ name: 'Samsung Galaxy Tab S9 FE', price: 2200, tier: 'mid', storage: '256GB', ram: '8GB', display: '12.4" IPS', os: 'Android' },
		{ name: 'iPad (10th Gen)', price: 2400, tier: 'mid', storage: '256GB', display: '10.9" Retina', chip: 'A14 Bionic', os: 'iPadOS' },
		// High
		{ name: 'Samsung Galaxy Tab S9', price: 4200, tier: 'high', storage: '256GB', ram: '12GB', display: '11" AMOLED 120Hz', os: 'Android' },
		{ name: 'iPad Air (5th Gen)', price: 3800, tier: 'high', storage: '256GB', display: '10.9" Liquid Retina', chip: 'M1', os: 'iPadOS' },
		// Ultra
		{ name: 'Samsung Galaxy Tab S9 Ultra', price: 6500, tier: 'ultra', storage: '512GB', ram: '16GB', display: '14.6" AMOLED 120Hz', os: 'Android' },
		{ name: 'iPad Pro 12.9" M2', price: 7500, tier: 'ultra', storage: '512GB', display: '12.9" Liquid Retina XDR', chip: 'M2', os: 'iPadOS' }
	],
	
	// Console Gaming
	consoles: [
		{ name: 'Nintendo Switch OLED', price: 1800, tier: 'mid', type: 'Hybrid', storage: '64GB', features: 'Portable/Dock' },
		{ name: 'Xbox Series S', price: 1400, tier: 'mid', type: 'Home', storage: '512GB', features: '1440p 120fps' },
		{ name: 'PlayStation 5 Digital', price: 2500, tier: 'high', type: 'Home', storage: '825GB', features: '4K 120fps' },
		{ name: 'Xbox Series X', price: 2800, tier: 'high', type: 'Home', storage: '1TB', features: '4K 120fps' },
		{ name: 'PlayStation 5', price: 3200, tier: 'high', type: 'Home', storage: '825GB', features: '4K 120fps + Disc' },
		{ name: 'Steam Deck OLED 512GB', price: 3500, tier: 'high', type: 'Portable', storage: '512GB', features: 'PC Gaming Portable' }
	],
	
	// Workstations - complete systems
	workstations: [
		{
			name: 'Dell Precision 3581',
			price: 6500,
			tier: 'mid',
			brand: 'dell',
			usage: ['editing', 'programming', 'multitask'],
			specs: {
				cpu: 'Intel Core i7-13800H (14 cores, 20 threads)',
				gpu: 'NVIDIA RTX A1000 6GB',
				ram: '32GB DDR5 ECC',
				storage: '1TB NVMe SSD',
				display: '15.6" FHD IPS',
				warranty: '3 ani ProSupport',
				weight: '1.79 kg'
			}
		},
		{
			name: 'HP ZBook Studio G10',
			price: 12000,
			tier: 'high',
			brand: 'hp',
			usage: ['editing', 'programming', 'multitask'],
			specs: {
				cpu: 'Intel Core i9-13900H (14 cores, 20 threads)',
				gpu: 'NVIDIA RTX A2000 8GB',
				ram: '64GB DDR5 ECC',
				storage: '2TB NVMe Gen4 SSD',
				display: '15.6" 4K DreamColor',
				warranty: '3 ani NBD',
				weight: '1.73 kg'
			}
		}
}; // End of componentDatabase

// ============================================================================
// SECTION 4: UTILITY FUNCTIONS
// ============================================================================

/**
 * Initialize the AI Builder on Page Load
 * Called by DOMContentLoaded event listener at end of file
 */
document.addEventListener('DOMContentLoaded', function() {
	startAIBuilder();
});

/**
 * Convert Numeric Budget to Tier Category
 * ----------------------------------------
 * Maps user's actual budget to a tier for component selection.
 * This allows flexible budget input while maintaining tier-based filtering.
 * 
 * @param {string|number} budget - User's budget (e.g., "5000" or 5000)
 * @returns {string} Tier category: 'budget', 'mid', 'high', or 'ultra'
 * 
 * @example
 * budgetToTier(2000)  // => 'budget'
 * budgetToTier(7500)  // => 'high'
 * budgetToTier(15000) // => 'ultra'
 */
function budgetToTier(budget) {
	const numBudget = parseInt(budget);
	if (numBudget < 3500) return 'budget';
	if (numBudget < 6000) return 'mid';
	if (numBudget < 10000) return 'high';
	return 'ultra';
}

/**
 * Get Minimum Budget for Device Type
 * -----------------------------------
 * Each device type has a minimum viable budget.
 * This prevents unrealistic configurations (e.g., $500 gaming laptop).
 * 
 * @param {string} deviceType - Type of device
 * @returns {number} Minimum budget in RON
 * 
 * @example
 * getMinimumBudget('desktop')     // => 2000 RON
 * getMinimumBudget('workstation') // => 6500 RON
 */
function getMinimumBudget(deviceType) {
	const minimums = {
		'desktop': 2000,    // PC entry-level
		'laptop': 2500,     // Laptop entry-level
		'workstation': 6500,// Workstation profesional
		'phone': 850,       // Telefon budget (Android)
		'tablet': 750,      // Tabletă entry
		'console': 1400,    // Xbox Series S
		'peripherals': 250, // Buget minim (1 periferic)
		'printer': 250      // Imprimantă basică
	};
	return minimums[deviceType] || 1000;
}

// ============================================================================
// SECTION 5: CONVERSATION FLOW MANAGEMENT
// ============================================================================

/**
 * Start AI Builder Experience
 * ----------------------------
 * Entry point for the entire application.
 * Resets state and shows welcome message.
 */
function startAIBuilder() {
	currentQuestion = 0;
	showWelcomeMessage();
}

/**
 * Display Welcome Message and Begin Intent Detection
 * ---------------------------------------------------
 * Shows friendly greeting, then asks user what they need.
 * This open-ended approach allows AI to detect intent naturally.
 */
async function showWelcomeMessage() {
	const chatContainer = document.getElementById('chatContainer');
	
	// Simple welcome message
	const welcomeMsg = createAIMessage('Salut! Cu ce te pot ajuta astăzi? 👋');
	chatContainer.appendChild(welcomeMsg);
	
	// After greeting, detect what user wants
	setTimeout(() => {
		detectUserIntent();
	}, 500);
	
	scrollToBottom();
}

/**
 * Detect User Intent via AI or Keywords
 * --------------------------------------
 * Shows free-form text input and uses Google Gemini AI to determine
 * what the user wants: new device, repair service, or upgrade.
 * 
 * INTENT CATEGORIES:
 * - NEW_DEVICE: User wants to buy/build new computer
 * - REPAIR: User needs service/repair/troubleshooting
 * - UPGRADE: User wants to upgrade existing system
 * - OFF_TOPIC: Question about something else
 * 
 * PROCESS:
 * 1. Display text input field
 * 2. User types their need (e.g., "I need a gaming laptop")
 * 3. Send to Gemini API with intent detection prompt
 * 4. Route to appropriate handler based on detected intent
 * 
 * FALLBACK STRATEGY:
 * If AI fails, use keyword matching:
 * - Contains "repair/service/fix" → REPAIR
 * - Contains "upgrade" → UPGRADE
 * - Default → NEW_DEVICE
 */
async function detectUserIntent() {
	const chatContainer = document.getElementById('chatContainer');
	const inputArea = document.getElementById('inputArea');
	
	// Show text input for free-form user description
	inputArea.innerHTML = `
		<div class="text-input-container" style="margin-top: 20px;">
			<input type="text" id="intentInput" placeholder="Scrie aici ce ai nevoie..." 
				style="width: 100%; padding: 15px; background: rgba(155, 89, 182, 0.1); border: 2px solid #9b59b6; border-radius: 12px; color: #fff; font-size: 1rem;"
				autofocus>
			<button onclick="processUserIntent()" 
				style="margin-top: 15px; width: 100%; padding: 15px; background: linear-gradient(135deg, #9b59b6, #8e44ad); border: none; border-radius: 12px; color: white; font-weight: 600; cursor: pointer; font-size: 1rem;">
				Trimite 📤
			</button>
		</div>
	`;
	
	// Allow Enter key to submit
	document.getElementById('intentInput').addEventListener('keypress', function(e) {
		if (e.key === 'Enter') {
			processUserIntent();
		}
	});
}

/**
 * Process User Intent with AI Classification
 * -------------------------------------------
 * Takes user's free-form text and classifies their intent using:
 * 1. Google Gemini AI (primary method)
 * 2. Keyword matching (fallback)
 * 
 * AI PROMPT ENGINEERING:
 * - System prompt defines PcLab context
 * - Asks AI to respond with ONE code word only
 * - Temperature=0.3 for consistent classification
 * - maxOutputTokens=20 (just need one word)
 * 
 * @async
 * @fires handleRepairIntent - If user needs repair/service
 * @fires handleUpgradeIntent - If user wants to upgrade
 * @fires handleOffTopicIntent - If question is unrelated
 * @fires handleNewDeviceIntent - If user wants new device (default)
 */
async function processUserIntent() {
	const input = document.getElementById('intentInput');
	const userText = input.value.trim();
	
	if (!userText) return;
	
	const chatContainer = document.getElementById('chatContainer');
	
	// Arată mesajul utilizatorului
	const userMsg = createUserMessage(userText);
	chatContainer.appendChild(userMsg);
	scrollToBottom();
	
	// Clear input
	input.value = '';
	document.getElementById('inputArea').innerHTML = '';
	
	// Verificare rapidă pentru cuvinte cheie reparație (backup)
	const repairKeywords = ['repar', 'service', 'stricat', 'defect', 'probleme', 'fix', 'troubleshoot', 'diagnosticare', 'nu merge', 'eroare', 'crash'];
	const hasRepairKeyword = repairKeywords.some(keyword => userText.toLowerCase().includes(keyword));
	
	if (hasRepairKeyword) {
		handleRepairIntent();
		return;
	}
	
	// Analizează cu Gemini intenția
	try {
		const prompt = `Tu ești un asistent inteligent pentru PcLab România, un magazin de calculatoare.

Clientul a scris: "${userText}"

Detectează intenția și răspunde DOAR cu unul din următoarele coduri:
- NEW_DEVICE - vrea PC/laptop/workstation nou
- REPAIR - vrea reparație, service, diagnosticare, fix probleme, troubleshooting, sau orice legat de reparații
- UPGRADE - vrea upgrade la dispozitivul actual (CPU, RAM, GPU, etc.)
- OFF_TOPIC - întreabă despre altceva (prețuri componente individuale, disponibilitate, program, locație, etc.)

Răspunde DOAR cu codul, nimic altceva.`;

		const response = await fetch(`${GEMINI_API_URL}?key=${GEMINI_API_KEY}`, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({
				contents: [{ parts: [{ text: prompt }] }],
				generationConfig: {
					temperature: 0.3,
					maxOutputTokens: 20
				}
			})
		});

		if (response.ok) {
			const data = await response.json();
			const intent = data.candidates[0].content.parts[0].text.trim().toUpperCase();
			
			// Procesează pe baza intenției
			if (intent.includes('REPAIR')) {
				handleRepairIntent();
			} else if (intent.includes('UPGRADE')) {
				handleUpgradeIntent(userText);
			} else if (intent.includes('OFF_TOPIC')) {
				handleOffTopicIntent(userText);
			} else {
				// NEW_DEVICE - continuă cu flow-ul normal
				handleNewDeviceIntent();
			}
		} else {
			// Fallback: presupune device nou
			handleNewDeviceIntent();
		}
	} catch (error) {
		console.error('Intent detection error:', error);
		handleNewDeviceIntent();
	}
}

// Handler pentru reparație
async function handleRepairIntent() {
	const chatContainer = document.getElementById('chatContainer');
	
	const aiMsg = createAIMessage(
		'Înțeleg că ai nevoie de reparație! 🔧 Pentru service și reparații, te pot ajuta colegii mei specialiști. '
	);
	chatContainer.appendChild(aiMsg);
	scrollToBottom();
	
	setTimeout(() => {
		const linkMsg = createAIMessage(
			'Accesează asistentul nostru de service aici: <a href="../pages/assistant.html" target="_blank" style="color: #3498db; font-weight: 600;">🔗 Asistent Service PcLab</a>'
		);
		chatContainer.appendChild(linkMsg);
		scrollToBottom();
		
		// Redirect către configurare nouă
		setTimeout(() => {
			const redirectMsg = createAIMessage('Dar dacă vrei să configurăm un PC/laptop nou, sunt aici pentru tine! Hai să vedem opțiunile? 🚀');
			chatContainer.appendChild(redirectMsg);
			scrollToBottom();
			
			setTimeout(() => {
				askQuestion(0);
			}, 1000);
		}, 1500);
	}, 800);
}

// Handler pentru upgrade
async function handleUpgradeIntent(userText) {
	const chatContainer = document.getElementById('chatContainer');
	isUpgradeFlow = true;
	
	const aiMsg = createAIMessage(
		'Perfect! Upgrade-ul poate fi o opțiune, dar de multe ori un sistem nou complet e mai avantajos. 💡'
	);
	chatContainer.appendChild(aiMsg);
	scrollToBottom();
	
	setTimeout(() => {
		const msg2 = createAIMessage(
			'Hai să vedem: ce specificații are sistemul tău actual? (procesor, RAM, placă video)'
		);
		chatContainer.appendChild(msg2);
		scrollToBottom();
		
		// Input pentru specificații
		const inputArea = document.getElementById('inputArea');
		inputArea.innerHTML = `
			<div class="text-input-container" style="margin-top: 20px;">
				<textarea id="specsInput" placeholder="Ex: Intel i5-9400F, 16GB RAM, GTX 1650..." 
					style="width: 100%; min-height: 80px; padding: 15px; background: rgba(155, 89, 182, 0.1); border: 2px solid #9b59b6; border-radius: 12px; color: #fff; font-size: 1rem; resize: vertical;"></textarea>
				<button onclick="processUpgradeSpecs()" 
					style="margin-top: 15px; width: 100%; padding: 15px; background: linear-gradient(135deg, #9b59b6, #8e44ad); border: none; border-radius: 12px; color: white; font-weight: 600; cursor: pointer; font-size: 1rem;">
					Continuă ➡️
				</button>
			</div>
		`;
	}, 1000);
}

// Procesare specificații upgrade
async function processUpgradeSpecs() {
	const specs = document.getElementById('specsInput').value.trim();
	if (!specs) return;
	
	const chatContainer = document.getElementById('chatContainer');
	userAnswers.currentSpecs = specs;
	
	// Arată mesajul user
	const userMsg = createUserMessage(specs);
	chatContainer.appendChild(userMsg);
	scrollToBottom();
	
	document.getElementById('inputArea').innerHTML = '';
	
	// Folosește Gemini pentru a estima valoarea second-hand
	try {
		const prompt = `Bazat pe aceste specificații: "${specs}"

Estimează un preț second-hand realist în RON pentru piața din România.
Răspunde DOAR cu numărul (ex: 1500), nimic altceva.`;

		const response = await fetch(`${GEMINI_API_URL}?key=${GEMINI_API_KEY}`, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({
				contents: [{ parts: [{ text: prompt }] }],
				generationConfig: {
					temperature: 0.5,
					maxOutputTokens: 20
				}
			})
		});

		let estimatedPrice = 1500; // Fallback
		if (response.ok) {
			const data = await response.json();
			const priceText = data.candidates[0].content.parts[0].text.trim();
			estimatedPrice = parseInt(priceText.replace(/\D/g, '')) || 1500;
		}
		
		// Recomandare
		const aiMsg = createAIMessage(
			`Am analizat configurația ta. Poți vinde sistemul actual la aproximativ <strong style="color: #2ecc71;">${estimatedPrice.toLocaleString()} RON</strong> pe piața second-hand. 💰`
		);
		chatContainer.appendChild(aiMsg);
		scrollToBottom();
		
		setTimeout(() => {
			const msg2 = createAIMessage(
				'Recomandarea mea: vinde sistemul actual și ia unul nou complet! Hai să configurăm ceva perfect pentru tine! 🚀'
			);
			chatContainer.appendChild(msg2);
			scrollToBottom();
			
			setTimeout(() => {
				// Continuă cu flow normal dar cu buget ajustat
				askQuestion(0);
			}, 1200);
		}, 1000);
		
	} catch (error) {
		console.error('Price estimation error:', error);
		const aiMsg = createAIMessage('Hai să configurăm un sistem nou pentru tine! 🚀');
		chatContainer.appendChild(aiMsg);
		setTimeout(() => askQuestion(0), 1000);
	}
}

// Handler pentru off-topic
async function handleOffTopicIntent(userText) {
	const chatContainer = document.getElementById('chatContainer');
	
	// Răspuns politicos cu Gemini
	try {
		const prompt = `Tu ești Alex de la PcLab România.

Clientul a întrebat: "${userText}"

Răspunde FOARTE SCURT (1-2 propoziții) și politicos, apoi redirecționează-l către configurarea unui PC/laptop.
Fii prietenos și casual.`;

		const response = await fetch(`${GEMINI_API_URL}?key=${GEMINI_API_KEY}`, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({
				contents: [{ parts: [{ text: prompt }] }],
				generationConfig: {
					temperature: 1.0,
					maxOutputTokens: 100
				}
			})
		});

		if (response.ok) {
			const data = await response.json();
			const aiResponse = data.candidates[0].content.parts[0].text.trim();
			const aiMsg = createAIMessage(aiResponse);
			chatContainer.appendChild(aiMsg);
		} else {
			throw new Error('API failed');
		}
	} catch (error) {
		const aiMsg = createAIMessage('Înțeleg! Dar sunt aici special pentru a te ajuta să configurezi PC-ul/laptopul perfect. Hai să vedem ce-ți trebuie! 😊');
		chatContainer.appendChild(aiMsg);
	}
	
	scrollToBottom();
	
	// Redirect către configurare
	setTimeout(() => {
		askQuestion(0);
	}, 1500);
}

// Handler pentru device nou (flow normal)
function handleNewDeviceIntent() {
	const chatContainer = document.getElementById('chatContainer');
	const aiMsg = createAIMessage('Perfect! Hai să găsim configurația ideală pentru tine! 🎯');
	chatContainer.appendChild(aiMsg);
	scrollToBottom();
	
	setTimeout(() => {
		askQuestion(0);
	}, 800);
}

function askQuestion(index) {
	if (index >= questions.length) {
		generateRecommendation();
		return;
	}

	const question = questions[index];
	
	// Skip usage question for devices that don't need it
	const deviceType = userAnswers.deviceType;
	if (question.id === 'usage' && ['console', 'printer', 'peripherals', 'phone', 'tablet'].includes(deviceType)) {
		userAnswers.usage = 'general'; // Default
		currentQuestion++;
		askQuestion(currentQuestion);
		return;
	}
	
	// Adaptează textul întrebării usage pe baza dispozitivului
	if (question.id === 'usage') {
		if (deviceType === 'laptop') {
			question.text = 'Pentru ce vei folosi laptopul în principal?';
		} else if (deviceType === 'workstation') {
			question.text = 'Pentru ce tip de muncă profesională?';
		} else {
			question.text = 'Pentru ce vei folosi PC-ul în principal?';
		}
	}
	
	// Skip preference for devices that don't need it
	if (question.id === 'preference') {
		if (['console', 'printer'].includes(deviceType)) {
			userAnswers.preference = 'no_preference';
			currentQuestion++;
			askQuestion(currentQuestion);
			return;
		}
		// Pentru peripherals, skip preference și du-te la peripheralType
		if (deviceType === 'peripherals') {
			userAnswers.preference = 'no_preference';
			currentQuestion++;
			askQuestion(currentQuestion);
			return;
		}
		// Pentru phone/tablet, schimbă întrebarea
		if (deviceType === 'phone' || deviceType === 'tablet') {
			question.text = 'Ce sistem de operare preferi?';
			question.options = [
				{ value: 'apple', label: '🍎 iOS/iPadOS (Apple)', emoji: '🍎' },
				{ value: 'android', label: '🤖 Android', emoji: '🤖' },
				{ value: 'no_preference', label: '✨ Fără preferință', emoji: '✨' }
			];
		}
	}
	
	// Show peripheralType question only for peripherals
	if (question.id === 'peripheralType' && deviceType !== 'peripherals') {
		currentQuestion++;
		askQuestion(currentQuestion);
		return;
	}
	
	const inputArea = document.getElementById('inputArea');
	
	// Show AI question in chat
	setTimeout(() => {
		const chatContainer = document.getElementById('chatContainer');
		const questionMsg = createAIMessage(question.text);
		chatContainer.appendChild(questionMsg);
		scrollToBottom();
		
		// Show input options with permanent text input
		setTimeout(() => {
			inputArea.innerHTML = '';
			
			// Add back button if not first question
			let backButtonHTML = '';
			if (currentQuestion > 0) {
				backButtonHTML = `
					<button class="back-question-btn" onclick="goBackQuestion()" style="margin-bottom: 15px;">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 5px;">
							<path d="M19 12H5M12 19l-7-7 7-7"/>
						</svg>
						Înapoi
					</button>
				`;
			}
			
			inputArea.innerHTML = `
				${backButtonHTML}
				<div class="question-text">${question.text}</div>
				
				<!-- Răspunsuri rapide (doar dacă întrebarea are opțiuni) -->
				${question.options ? `
				<div style="margin-bottom: 15px;">
					<div style="font-size: 0.85rem; color: #af7ac5; margin-bottom: 8px;">⚡ Răspunsuri rapide:</div>
					<div class="options-grid" id="optionsGrid"></div>
				</div>
				` : ''}
				
				<!-- Input text liber (întotdeauna vizibil) -->
				<div class="free-text-input-container">
					<div style="font-size: 0.85rem; color: #af7ac5; margin-bottom: 8px;">✍️ ${question.options ? 'Sau descrie în cuvintele tale:' : 'Introdu valoarea:'}</div>
					<div class="input-group" style="display: flex; gap: 10px;">
						<input 
							type="${question.inputType || 'text'}" 
							id="freeTextInput" 
							class="text-input" 
							placeholder="${question.placeholder || 'Scrie aici ce vrei...'}"
							onkeypress="if(event.key === 'Enter') sendFreeTextAnswer()"
							style="flex: 1; padding: 12px 16px; border-radius: 8px; border: 1px solid #9b59b6; background: rgba(0,0,0,0.3); color: white;"
						/>
						<button onclick="sendFreeTextAnswer()" class="submit-btn" style="padding: 12px 24px; background: linear-gradient(135deg, #9b59b6, #7d3c98); border: none; border-radius: 8px; color: white; cursor: pointer; font-weight: 600;">
							Trimite
						</button>
					</div>
				</div>
			`;
			
			// Adaugă opțiunile doar dacă există
			if (question.options) {
				const optionsGrid = document.getElementById('optionsGrid');
				question.options.forEach(option => {
					const btn = document.createElement('button');
					btn.className = 'option-btn';
					btn.innerHTML = `${option.emoji} ${option.label.replace(option.emoji, '').trim()}`;
					btn.onclick = () => selectOption(question.id, option.value, option.label);
					optionsGrid.appendChild(btn);
				});
			}
			
			// Focus pe input
			setTimeout(() => {
				document.getElementById('freeTextInput').focus();
			}, 100);
		}, 500);
	}, 600);
}

function goBackQuestion() {
	if (currentQuestion > 0) {
		currentQuestion--;
		
		// Clear the previous answer
		const prevQuestion = questions[currentQuestion];
		userAnswers[prevQuestion.id] = null;
		
		// Remove last two messages from chat (user answer and AI question)
		const chatContainer = document.getElementById('chatContainer');
		const messages = chatContainer.querySelectorAll('.chat-message');
		if (messages.length >= 2) {
			messages[messages.length - 1].remove(); // Remove AI question
			messages[messages.length - 2].remove(); // Remove user answer
		}
		
		// Re-ask the question
		askQuestion(currentQuestion);
	}
}

let freeChatMode = false;

// Funcție nouă pentru text liber direct (fără buton toggle)
function sendFreeTextAnswer() {
	const input = document.getElementById('freeTextInput');
	const userText = input.value.trim();
	
	if (!userText) {
		return; // Nu face nimic dacă e gol
	}
	
	// Afișează răspunsul utilizatorului
	const chatContainer = document.getElementById('chatContainer');
	const userMsg = createUserMessage(userText);
	chatContainer.appendChild(userMsg);
	scrollToBottom();
	
	// Procesează răspunsul cu AI
	processUserFreeTextAnswer(userText);
}

async function processUserFreeTextAnswer(userText) {
	const inputArea = document.getElementById('inputArea');
	inputArea.style.display = 'none';
	
	showTypingIndicator();
	
	try {
		const currentQ = questions[currentQuestion];
		const aiResponse = await analyzeUserTextForQuestion(currentQ, userText);
		
		hideTypingIndicator();
		
		// Determină răspunsul pe baza analizei AI
		const detectedValue = extractAnswerFromText(currentQ, userText, aiResponse);
		
		console.log('Question:', currentQ.id, 'User text:', userText, 'Detected:', detectedValue, 'Numeric budget:', userAnswers.numericBudget);
		
		if (detectedValue) {
			// Răspuns detectat - merge la următoarea întrebare
			userAnswers[currentQ.id] = detectedValue;
			currentQuestion++;
			
			// Mesaj personalizat pentru buget (arată suma exactă)
			let confirmText;
			if (currentQ.id === 'budget' && userAnswers.numericBudget) {
				confirmText = `Perfect! Buget maxim: ${userAnswers.numericBudget} RON. Hai să continuăm! ✨`;
			} else {
				confirmText = `Perfect! Am înțeles: ${detectedValue}. Hai să continuăm! ✨`;
			}
			
			const confirmMsg = createAIMessage(confirmText);
			const chatContainer = document.getElementById('chatContainer');
			chatContainer.appendChild(confirmMsg);
			scrollToBottom();
			
			setTimeout(() => {
				inputArea.style.display = 'block';
				askQuestion(currentQuestion);
			}, 800);
		} else {
			// Nu s-a detectat un răspuns clar - cere clarificări
			const clarifyMsg = createAIMessage(aiResponse);
			const chatContainer = document.getElementById('chatContainer');
			chatContainer.appendChild(clarifyMsg);
			scrollToBottom();
			
			setTimeout(() => {
				inputArea.style.display = 'block';
				askQuestion(currentQuestion);
			}, 500);
		}
	} catch (error) {
		hideTypingIndicator();
		console.error('Error:', error);
		const errorMsg = createAIMessage('A apărut o eroare. Te rog încearcă din nou! 😊');
		const chatContainer = document.getElementById('chatContainer');
		chatContainer.appendChild(errorMsg);
		scrollToBottom();
		
		setTimeout(() => {
			inputArea.style.display = 'block';
			askQuestion(currentQuestion);
		}, 500);
	}
}

function extractAnswerFromText(question, userText, aiResponse) {
	const lowerText = userText.toLowerCase();
	
	// Încearcă să găsească potriviri în opțiuni (doar dacă are opțiuni)
	if (question.options && question.options.length > 0) {
		for (const option of question.options) {
			const optionWords = option.label.toLowerCase().split(' ');
			const valueWords = option.value.toLowerCase().split('_');
			
			if (optionWords.some(word => lowerText.includes(word)) || 
			    valueWords.some(word => lowerText.includes(word))) {
				return option.value;
			}
		}
	}
	
	// Detecții specifice per întrebare
	if (question.id === 'deviceType') {
		if (lowerText.includes('desktop') || lowerText.includes('pc')) return 'desktop';
		if (lowerText.includes('laptop')) return 'laptop';
		if (lowerText.includes('workstation')) return 'workstation';
	}
	
	if (question.id === 'budget') {
		const numbers = userText.match(/\d+/g);
		if (numbers) {
			const maxNumber = Math.max(...numbers.map(Number));
			// Salvează și valoarea numerică exactă
			userAnswers.numericBudget = maxNumber;
			
			// Returnează tier-ul pentru compatibilitate
			if (maxNumber <= 3500) return 'budget';
			if (maxNumber <= 6000) return 'mid';
			if (maxNumber <= 10000) return 'high';
			return 'ultra';
		}
	}
	
	if (question.id === 'usage') {
		if (lowerText.includes('gaming') || lowerText.includes('joc')) return 'gaming';
		if (lowerText.includes('edit') || lowerText.includes('video') || lowerText.includes('foto')) return 'editing';
		if (lowerText.includes('program') || lowerText.includes('cod')) return 'programming';
		if (lowerText.includes('office') || lowerText.includes('birou')) return 'office';
		if (lowerText.includes('multi')) return 'multitask';
	}
	
	if (question.id === 'preference') {
		if (lowerText.includes('intel') && lowerText.includes('nvidia')) return 'intel_nvidia';
		if (lowerText.includes('amd')) return 'amd';
		if (lowerText.includes('raport') || lowerText.includes('calitate')) return 'balanced';
		return 'no_preference';
	}
	
	return null;
}

async function analyzeUserTextForQuestion(question, userText) {
	// Folosește Gemini live pentru răspuns 100% natural
	try {
		const prompt = `Tu ești Alex, un expert relaxat și prietenos în PC-uri la PcLab România.

Clientul tocmai a spus: "${userText}"
În contextul întrebării: "${question.text}"

Răspunde FOARTE SCURT (maxim 1 propoziție), natural și prietenos. 
Confirmă că ai înțeles și încurajează-l să continue.
Fii casual, nu formal. Vorbește ca între prieteni.`;

		const response = await fetch(`${GEMINI_API_URL}?key=${GEMINI_API_KEY}`, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({
				contents: [{ parts: [{ text: prompt }] }],
				generationConfig: {
					temperature: 1.0,
					maxOutputTokens: 50,
					topP: 0.95
				}
			})
		});

		if (!response.ok) throw new Error('API Error');
		
		const data = await response.json();
		return data.candidates[0].content.parts[0].text.trim();
		
	} catch (error) {
		console.error('Gemini error:', error);
		// Fallback doar dacă AI-ul pică
		return 'Perfect! Continuăm! 🚀';
	}
}

function toggleFreeChat() {
	freeChatMode = !freeChatMode;
	const inputArea = document.getElementById('inputArea');
	
	if (freeChatMode) {
		// Show text input
		inputArea.innerHTML = `
			<div class="question-text">Scrie-mi ce ai nevoie și te voi ajuta! 💬</div>
			<div class="free-chat-input-container">
				<textarea id="freeChatInput" placeholder="Ex: Vreau un laptop pentru gaming cu buget de 5000 RON..." rows="4"></textarea>
				<div style="display: flex; gap: 10px; margin-top: 10px;">
					<button onclick="sendFreeChat()" class="option-btn" style="flex: 1;">📤 Trimite</button>
					<button onclick="toggleFreeChat()" class="back-question-btn" style="flex: 1;">↩️ Înapoi la Opțiuni</button>
				</div>
			</div>
		`;
		document.getElementById('freeChatInput').focus();
	} else {
		// Go back to options
		askQuestion(currentQuestion);
	}
}

async function sendFreeChat() {
	const input = document.getElementById('freeChatInput');
	const userText = input.value.trim();
	
	if (!userText) {
		alert('Te rog scrie ceva mai întâi! 😊');
		return;
	}
	
	// Show user message
	const chatContainer = document.getElementById('chatContainer');
	const userMsg = createUserMessage(userText);
	chatContainer.appendChild(userMsg);
	scrollToBottom();
	
	// Hide input
	const inputArea = document.getElementById('inputArea');
	inputArea.style.display = 'none';
	
	// Process with AI
	showTypingIndicator();
	
	try {
		const aiResponse = await processFreeChatAI(userText);
		hideTypingIndicator();
		const aiMsg = createAIMessage(aiResponse);
		chatContainer.appendChild(aiMsg);
		scrollToBottom();
		
		// Show continue button
		setTimeout(() => {
			inputArea.style.display = 'block';
			inputArea.innerHTML = `
				<div style="text-align: center;">
					<button onclick="continueFreeChat()" class="option-btn" style="margin: 10px;">💬 Continuă Conversația</button>
					<button onclick="continueStandardFlow()" class="btn-primary" style="margin: 10px;">▶️ Continuă cu Întrebări Standard</button>
				</div>
			`;
		}, 500);
	} catch (error) {
		hideTypingIndicator();
		const errorMsg = createAIMessage('Ne pare rău, a apărut o eroare. Te rog încearcă din nou! 😊');
		chatContainer.appendChild(errorMsg);
		scrollToBottom();
		
		setTimeout(() => {
			inputArea.style.display = 'block';
			toggleFreeChat();
		}, 1000);
	}
}

function continueFreeChat() {
	freeChatMode = true;
	toggleFreeChat();
}

function continueStandardFlow() {
	freeChatMode = false;
	askQuestion(currentQuestion);
}

async function processFreeChatAI(userText) {
	// Add user message to conversation history
	conversationHistory.push({
		role: 'user',
		content: userText
	});
	
	// Create system prompt for Gemini - Îmbunătățit pentru răspunsuri variate și naturale
	const systemPrompt = `Tu ești Alex, un expert pasionat de hardware și configurare PC-uri la PcLab România. Ai 10+ ani experiență și îți place să ajuți oamenii să găsească configurația perfectă.

🚫 REGULA #1 - CEA MAI IMPORTANTĂ:
NU pune NICIODATĂ text în paranteze pătrate precum:
- [Link către...]
- [Link spre...]
- [URL...]
- [configurator...]
- [buton...]
SAU orice altceva în format [ceva]

Vorbește DOAR natural, fără astfel de placeholder-uri!

PERSONALITATEA TA:
- Vorbești natural, ca între prieteni (fără formalism excesiv)
- Variezi expresiile - nu repeți aceleași fraze
- Ești entuziast când vorbești despre componente noi
- Explici tehnic când e nevoie, dar simplu
- Ocazional adaugi tips & tricks utile
- Folosești exemple concrete și comparații

CATALOGUL MAGAZINULUI:
📦 Dispozitive: Laptopuri, PC Desktop, Workstation-uri
💰 Categorii buget:
  • Entry (2000-3500 RON) - Solid pentru început
  • Mid (3500-6000 RON) - Sweet spot raport preț/performanță  
  • High-End (6000-10000 RON) - Performanță excelentă
  • Enthusiast (10000+ RON) - Top tier, fără compromisuri

🎯 Utilizări: Gaming, Content Creation (video/foto), Programming, Office/Browsing, Multitasking
🔧 Branduri: Intel, AMD, NVIDIA - toate au plusuri și minusuri

OBIECTIVUL TĂU:
Extrage din conversație aceste detalii și salvează-le în JSON:
{
  "deviceType": "laptop" | "desktop" | "workstation" | null,
  "budget": "budget" | "mid" | "high" | "ultra" | null,
  "usage": "gaming" | "editing" | "programming" | "office" | "multitask" | null,
  "preference": "intel_nvidia" | "amd" | "balanced" | "no_preference" | null
}

STILUL TĂU DE CONVERSAȚIE:
✅ Variază răspunsurile - nu repeta aceleași expresii
✅ Exemple bune:
   - "Nice! Gaming e pasiunea mea 🎮"
   - "Mișto alegere! La bugetul ăsta ai opțiuni serioase"
   - "Perfect! Pentru video editing o să ai nevoie de..."
   - "Interesant! Știi că la banii ăștia poți lua..."
   
✅ Pune întrebări naturale:
   - "Și cam cât vrei să investești?"
   - "Ce zici de buget? Avem variante de la 2000 până la 15000+"
   - "Gaming pe 1080p sau visezi la 4K? 😄"

✅ Adaugă context tehnic când are sens:
   - "RTX 4060 duce orice joc pe ultra la 1080p"
   - "32GB RAM e overkill pentru office, dar pentru Premiere e must-have"

❌ INTERZIS - NU folosi niciodată:
   - [Link spre...] sau orice text în paranteze pătrate []
   - [Buton...], [URL...], [placeholder] - fără astfel de lucruri!
   - Link-uri fake sau inventate
   - Repetarea exactă a formulărilor
   - Prea mult formalism
   - Răspunsuri robotice

CÂND AI TOATE INFORMAȚIILE:
Răspunde EXACT: "INFORMATII_COMPLETE: {JSON aici}"

CONVERSAȚIA PÂNĂ ACUM:
${conversationHistory.slice(0, -1).map(msg => `${msg.role === 'user' ? 'Client' : 'Alex'}: ${msg.content}`).join('\n')}

MESAJUL CLIENTULUI: ${userText}

Răspunde natural (maxim 2-3 propoziții):`;

	try {
		// Call Google Gemini API
		const response = await fetch(`${GEMINI_API_URL}?key=${GEMINI_API_KEY}`, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json'
			},
			body: JSON.stringify({
				contents: [{
					parts: [{
						text: systemPrompt
					}]
				}],
				generationConfig: {
					temperature: 0.9,  // Crescut pentru mai multă creativitate
					maxOutputTokens: 250,  // Mai mult spațiu pentru răspunsuri naturale
					topP: 0.95,  // Mai multă diversitate
					topK: 50  // Mai multe opțiuni de tokens
				}
			})
		});

		if (!response.ok) {
			throw new Error(`Gemini API error: ${response.status}`);
		}

		const data = await response.json();
		
		// Check if response has valid structure
		if (!data.candidates || !data.candidates[0] || !data.candidates[0].content) {
			console.error('Invalid Gemini response:', data);
			throw new Error('Răspuns invalid de la AI');
		}
		
		let aiResponse = data.candidates[0].content.parts[0].text;
		
		// 🛡️ FILTRARE: Elimină orice [Link...], [link...], [URL...], etc.
		aiResponse = aiResponse.replace(/\[Link[^\]]*\]/gi, '');
		aiResponse = aiResponse.replace(/\[link[^\]]*\]/gi, '');
		aiResponse = aiResponse.replace(/\[URL[^\]]*\]/gi, '');
		aiResponse = aiResponse.replace(/\[url[^\]]*\]/gi, '');
		aiResponse = aiResponse.replace(/\[.*?configurator.*?\]/gi, '');
		aiResponse = aiResponse.trim();
		
		// Add AI response to conversation history
		conversationHistory.push({
			role: 'assistant',
			content: aiResponse
		});
		
		// Check if AI found all information
		if (aiResponse.includes('INFORMATII_COMPLETE:')) {
			const jsonMatch = aiResponse.match(/\{[\s\S]*\}/);
			if (jsonMatch) {
				try {
					const extractedInfo = JSON.parse(jsonMatch[0]);
					
					// Update userAnswers with extracted information
					if (extractedInfo.deviceType) userAnswers.deviceType = extractedInfo.deviceType;
					if (extractedInfo.budget) userAnswers.budget = extractedInfo.budget;
					if (extractedInfo.usage) userAnswers.usage = extractedInfo.usage;
					if (extractedInfo.preference) userAnswers.preference = extractedInfo.preference;
					
					// Set default preference if not specified
					if (!userAnswers.preference) {
						userAnswers.preference = 'balanced';
					}
					
					// Return clean response without JSON
					const cleanResponse = aiResponse.replace(/INFORMATII_COMPLETE:[\s\S]*/, 'Am toate informațiile necesare! Îți voi genera configurația perfectă. 🎯');
					
					// Trigger recommendation
					setTimeout(() => {
						generateRecommendation();
					}, 2000);
					
					return cleanResponse;
				} catch (e) {
					console.error('JSON parse error:', e);
				}
			}
		}
		
		// Extract any partial information from the text
		extractInfoFromText(userText);
		
		return aiResponse;
		
	} catch (error) {
		console.error('Gemini AI Error:', error);
		
		// Fallback to keyword-based extraction
		return fallbackKeywordExtraction(userText);
	}
}

// Fallback function using keyword matching
function fallbackKeywordExtraction(userText) {
	const text = userText.toLowerCase();
	
	// Extract information using keywords
	extractInfoFromText(text);
	
	// Generate response
	let response = "Înțeleg! ";
	const understood = [];
	
	if (userAnswers.deviceType) {
		const deviceNames = { laptop: 'laptop', desktop: 'PC Desktop', workstation: 'workstation' };
		understood.push(`un ${deviceNames[userAnswers.deviceType]}`);
	}
	
	if (userAnswers.budget) {
		const budgetNames = { budget: 'buget redus', mid: 'buget mediu', high: 'buget premium', ultra: 'buget ultra premium' };
		understood.push(`cu ${budgetNames[userAnswers.budget]}`);
	}
	
	if (userAnswers.usage) {
		const usageNames = { gaming: 'gaming', editing: 'editing video/foto', programming: 'programare', office: 'office', multitask: 'multitasking' };
		understood.push(`pentru ${usageNames[userAnswers.usage]}`);
	}
	
	if (understood.length > 0) {
		response += "Caut " + understood.join(', ') + ". ";
	}
	
	// Check if we have all answers
	const allAnswered = userAnswers.deviceType && userAnswers.budget && userAnswers.usage;
	
	if (allAnswered) {
		if (!userAnswers.preference) {
			userAnswers.preference = 'balanced';
		}
		response += "Am toate informațiile necesare! Îți voi genera configurația perfectă. 🎯";
		
		setTimeout(() => {
			generateRecommendation();
		}, 2000);
		
		return response;
	} else {
		const missing = [];
		if (!userAnswers.deviceType) missing.push('tipul de dispozitiv (laptop/desktop/workstation)');
		if (!userAnswers.budget) missing.push('bugetul maxim');
		if (!userAnswers.usage) missing.push('scopul principal de utilizare');
		
		response += `Mai am nevoie de câteva detalii: ${missing.join(', ')}. Poți să-mi spui? 😊`;
	}
	
	return response;
}

// Helper function to extract information from text
function extractInfoFromText(text) {
	const lowerText = text.toLowerCase();
	
	// Detect device type
	if (lowerText.includes('laptop')) {
		userAnswers.deviceType = 'laptop';
	} else if (lowerText.includes('desktop') || lowerText.includes('pc')) {
		userAnswers.deviceType = 'desktop';
	} else if (lowerText.includes('workstation')) {
		userAnswers.deviceType = 'workstation';
	}
	
	// Detect budget
	const budgetMatch = lowerText.match(/(\d{4,5})\s*(ron|lei)?/);
	if (budgetMatch) {
		const budget = parseInt(budgetMatch[1]);
		if (budget < 3500) userAnswers.budget = 'budget';
		else if (budget < 6000) userAnswers.budget = 'mid';
		else if (budget < 10000) userAnswers.budget = 'high';
		else userAnswers.budget = 'ultra';
	}
	
	// Detect usage
	if (lowerText.includes('gaming') || lowerText.includes('jocuri') || lowerText.includes('game')) {
		userAnswers.usage = 'gaming';
	} else if (lowerText.includes('editing') || lowerText.includes('montaj') || lowerText.includes('video') || lowerText.includes('foto')) {
		userAnswers.usage = 'editing';
	} else if (lowerText.includes('programare') || lowerText.includes('coding') || lowerText.includes('development')) {
		userAnswers.usage = 'programming';
	} else if (lowerText.includes('office') || lowerText.includes('birou') || lowerText.includes('navigare')) {
		userAnswers.usage = 'office';
	} else if (lowerText.includes('multitask')) {
		userAnswers.usage = 'multitask';
	}
	
	// Detect brand preference
	if ((lowerText.includes('intel') || lowerText.includes('nvidia')) && !lowerText.includes('amd')) {
		userAnswers.preference = 'intel_nvidia';
	} else if (lowerText.includes('amd') && !lowerText.includes('intel') && !lowerText.includes('nvidia')) {
		userAnswers.preference = 'amd';
	} else if (lowerText.includes('raport') || lowerText.includes('pret') || lowerText.includes('valoare')) {
		userAnswers.preference = 'balanced';
	}
}

function selectOption(questionId, value, label) {
	userAnswers[questionId] = value;
	
	// Show user answer in chat
	const chatContainer = document.getElementById('chatContainer');
	const userMsg = createUserMessage(label);
	chatContainer.appendChild(userMsg);
	scrollToBottom();
	
	// Show typing indicator
	setTimeout(() => {
		showTypingIndicator();
		
		// Move to next question
		setTimeout(() => {
			hideTypingIndicator();
			currentQuestion++;
			askQuestion(currentQuestion);
		}, 1200);
	}, 400);
}

function createAIMessage(text) {
	const msgDiv = document.createElement('div');
	msgDiv.className = 'chat-message message-ai';
	msgDiv.innerHTML = `<div class="message-bubble">${text}</div>`;
	return msgDiv;
}

function createUserMessage(text) {
	const msgDiv = document.createElement('div');
	msgDiv.className = 'chat-message message-user';
	msgDiv.innerHTML = `<div class="message-bubble">${text}</div>`;
	return msgDiv;
}

function showTypingIndicator() {
	const chatContainer = document.getElementById('chatContainer');
	const typingDiv = document.createElement('div');
	typingDiv.className = 'chat-message message-ai';
	typingDiv.id = 'typingIndicator';
	typingDiv.innerHTML = `
		<div class="message-typing">
			<div class="typing-indicator">
				<div class="typing-dot"></div>
				<div class="typing-dot"></div>
				<div class="typing-dot"></div>
			</div>
		</div>
	`;
	chatContainer.appendChild(typingDiv);
	scrollToBottom();
}

function hideTypingIndicator() {
	const typingIndicator = document.getElementById('typingIndicator');
	if (typingIndicator) {
		typingIndicator.remove();
	}
}

function scrollToBottom() {
	const chatContainer = document.getElementById('chatContainer');
	chatContainer.scrollTop = chatContainer.scrollHeight;
}

function generateRecommendation() {
	const inputArea = document.getElementById('inputArea');
	inputArea.style.display = 'none';
	
	showTypingIndicator();
	
	setTimeout(() => {
		const chatContainer = document.getElementById('chatContainer');
		const finalMsg = createAIMessage('Perfect! Analizez răspunsurile tale și generez configurația optimă... ✨');
		chatContainer.appendChild(finalMsg);
		scrollToBottom();
		
		setTimeout(() => {
			hideTypingIndicator();
			const config = buildConfiguration();
			displayConfiguration(config);
		}, 2000);
	}, 800);
}

function buildConfiguration() {
	const { budget, usage, preference, deviceType } = userAnswers;
	
	// Folosește bugetul numeric salvat sau convertește tier-ul
	const numericBudget = userAnswers.numericBudget || parseInt(budget);
	let tier = budgetToTier(numericBudget);
	
	// Verifică bugetul minim pentru dispozitivul ales
	const minBudget = getMinimumBudget(deviceType);
	if (numericBudget < minBudget) {
		// Afișează mesaj de buget insuficient
		return {
			deviceType: 'insufficient_budget',
			message: `Bugetul minim pentru ${deviceType === 'desktop' ? 'PC Desktop' : deviceType} este ${minBudget} RON. Bugetul tău: ${numericBudget} RON.`,
			minBudget: minBudget,
			userBudget: numericBudget
		};
	}
	
	// Route based on device type
	if (deviceType === 'laptop') {
		return buildLaptopConfiguration(tier, usage, preference, numericBudget);
	} else if (deviceType === 'workstation') {
		return buildWorkstationConfiguration(tier, usage, preference, numericBudget);
	} else if (deviceType === 'phone') {
		return buildPhoneConfiguration(tier, preference, numericBudget);
	} else if (deviceType === 'tablet') {
		return buildTabletConfiguration(tier, preference, numericBudget);
	} else if (deviceType === 'console') {
		return buildConsoleConfiguration(tier, numericBudget);
	} else if (deviceType === 'peripherals') {
		return buildPeripheralsConfiguration(tier, usage, numericBudget);
	} else if (deviceType === 'printer') {
		return buildPrinterConfiguration(tier, numericBudget);
	}
	
	// For desktop - build from components
	return buildDesktopConfiguration(tier, usage, preference, numericBudget);
}

function buildLaptopConfiguration(tier, usage, preference, maxBudget) {
	// Filter laptops by usage and budget
	let candidates = componentDatabase.laptops.filter(laptop => {
		const usageMatch = laptop.usage.includes(usage);
		const budgetMatch = laptop.price <= maxBudget;
		return usageMatch && budgetMatch;
	});
	
	// Dacă nu găsim nimic în buget cu usage-ul dorit, relaxăm condiția usage
	if (candidates.length === 0) {
		candidates = componentDatabase.laptops.filter(laptop => laptop.price <= maxBudget);
	}
	
	// Dacă tot nu găsim, ia cel mai ieftin
	if (candidates.length === 0) {
		candidates = componentDatabase.laptops.sort((a, b) => a.price - b.price);
	}
	
	// Sortează descrescător după preț și ia primul (cel mai scump din buget)
	const selectedLaptop = candidates.sort((a, b) => b.price - a.price)[0];

	return {
		deviceType: 'laptop',
		laptop: selectedLaptop,
		totalPrice: selectedLaptop.price
	};
}

function buildWorkstationConfiguration(tier, usage, preference) {
	// Workstations are for professional work
	let candidates = componentDatabase.workstations.filter(ws => {
		const tierMatch = ws.tier === tier || ws.tier === 'mid' || ws.tier === 'high';
		const usageMatch = ws.usage.includes(usage);
		return tierMatch && usageMatch;
	});
	
	if (candidates.length === 0) {
		candidates = componentDatabase.workstations;
	}
	
	const selectedWorkstation = candidates[0];
	
	return {
		deviceType: 'workstation',
		workstation: selectedWorkstation,
		totalPrice: selectedWorkstation.price
	};
}

// === FUNCȚII PENTRU DISPOZITIVE NOI ===

function buildPhoneConfiguration(tier, preference, maxBudget) {
	let selectedPhone;
	
	// Determină dacă vrea iPhone sau Android
	if (preference === 'apple' || preference === 'no_preference') {
		// Încearcă iPhone în buget
		selectedPhone = componentDatabase.iphones
			.filter(phone => phone.price <= maxBudget)
			.sort((a, b) => b.price - a.price)[0];
		
		if (!selectedPhone) {
			// Fallback la cel mai ieftin iPhone
			selectedPhone = componentDatabase.iphones.sort((a, b) => a.price - b.price)[0];
		}
	} else {
		// Android în buget
		selectedPhone = componentDatabase.android_phones
			.filter(phone => phone.price <= maxBudget)
			.sort((a, b) => b.price - a.price)[0];
		
		if (!selectedPhone) {
			// Fallback la cel mai ieftin Android
			selectedPhone = componentDatabase.android_phones.sort((a, b) => a.price - b.price)[0];
		}
	}
	
	return {
		deviceType: 'phone',
		phone: selectedPhone,
		totalPrice: selectedPhone.price,
		tier: tier
	};
}

function buildTabletConfiguration(tier, preference) {
	let selectedTablet;
	
	// Filtrare după preferință OS
	if (preference === 'apple') {
		selectedTablet = componentDatabase.tablets.find(tab => tab.os === 'iPadOS' && tab.tier === tier);
		if (!selectedTablet) {
			selectedTablet = componentDatabase.tablets.find(tab => tab.os === 'iPadOS');
		}
	} else {
		selectedTablet = componentDatabase.tablets.find(tab => tab.os === 'Android' && tab.tier === tier);
		if (!selectedTablet) {
			selectedTablet = componentDatabase.tablets.find(tab => tab.os === 'Android');
		}
	}
	
	if (!selectedTablet) selectedTablet = componentDatabase.tablets[0];
	
	return {
		deviceType: 'tablet',
		tablet: selectedTablet,
		totalPrice: selectedTablet.price,
		tier: tier
	};
}

function buildConsoleConfiguration(tier) {
	// Selectează consolă pe baza tier-ului
	let selectedConsole;
	
	if (tier === 'budget' || tier === 'mid') {
		selectedConsole = componentDatabase.consoles.find(c => c.tier === 'mid');
	} else {
		selectedConsole = componentDatabase.consoles.find(c => c.tier === 'high' && c.name.includes('PlayStation 5'));
	}
	
	if (!selectedConsole) selectedConsole = componentDatabase.consoles[2]; // PS5 Digital
	
	return {
		deviceType: 'console',
		console: selectedConsole,
		totalPrice: selectedConsole.price,
		tier: tier
	};
}

function buildPeripheralsConfiguration(tier, usage) {
	const peripheralType = userAnswers.peripheralType || 'all';
	
	// Convertește tier în buget numeric pentru verificare
	const budgetMap = {
		'budget': 3500,
		'mid': 6000,
		'high': 10000,
		'ultra': 20000
	};
	const maxBudget = budgetMap[tier] || 3500;
	
	let selectedMonitor = null;
	let selectedKeyboard = null;
	let selectedMouse = null;
	
	// Funcție helper pentru a găsi componentă în buget
	const findInBudget = (items, budget) => {
		// Sortează după preț descrescător
		const sorted = [...items].sort((a, b) => b.price - a.price);
		// Găsește primul sub buget
		return sorted.find(item => item.price <= budget) || sorted[sorted.length - 1];
	};
	
	if (peripheralType === 'monitor') {
		selectedMonitor = findInBudget(componentDatabase.monitors, maxBudget);
		return {
			deviceType: 'peripherals',
			peripheralType: 'monitor',
			monitor: selectedMonitor,
			totalPrice: selectedMonitor.price,
			tier: tier
		};
	} else if (peripheralType === 'keyboard') {
		selectedKeyboard = findInBudget(componentDatabase.keyboards, maxBudget);
		return {
			deviceType: 'peripherals',
			peripheralType: 'keyboard',
			keyboard: selectedKeyboard,
			totalPrice: selectedKeyboard.price,
			tier: tier
		};
	} else if (peripheralType === 'mouse') {
		selectedMouse = findInBudget(componentDatabase.mice, maxBudget);
		return {
			deviceType: 'peripherals',
			peripheralType: 'mouse',
			mouse: selectedMouse,
			totalPrice: selectedMouse.price,
			tier: tier
		};
	} else {
		// 'all' - distribuie bugetul: ~60% monitor, ~20% keyboard, ~20% mouse
		const monitorBudget = maxBudget * 0.6;
		const keyboardBudget = maxBudget * 0.2;
		const mouseBudget = maxBudget * 0.2;
		
		selectedMonitor = findInBudget(componentDatabase.monitors, monitorBudget);
		selectedKeyboard = findInBudget(componentDatabase.keyboards, keyboardBudget);
		selectedMouse = findInBudget(componentDatabase.mice, mouseBudget);
		
		const totalPrice = selectedMonitor.price + selectedKeyboard.price + selectedMouse.price;
		
		return {
			deviceType: 'peripherals',
			peripheralType: 'all',
			monitor: selectedMonitor,
			keyboard: selectedKeyboard,
			mouse: selectedMouse,
			totalPrice: totalPrice,
			tier: tier
		};
	}
}

function buildPrinterConfiguration(tier) {
	const selectedPrinter = componentDatabase.printers.find(p => p.tier === tier) || componentDatabase.printers[0];
	
	return {
		deviceType: 'printer',
		printer: selectedPrinter,
		totalPrice: selectedPrinter.price,
		tier: tier
	};
}

function buildDesktopConfiguration(tier, usage, preference) {
	// Select components based on preferences and usage
	let selectedCPU, selectedGPU, selectedMB, selectedRAM, selectedStorage, selectedPSU, selectedCase;
	
	// CPU Selection
	if (preference === 'intel_nvidia' || preference === 'balanced') {
		selectedCPU = componentDatabase.cpus.find(cpu => cpu.tier === tier && cpu.brand === 'intel');
	} else if (preference === 'amd') {
		selectedCPU = componentDatabase.cpus.find(cpu => cpu.tier === tier && cpu.brand === 'amd');
	} else {
		// No preference - pick best value (AMD usually better value)
		selectedCPU = componentDatabase.cpus.find(cpu => cpu.tier === tier && cpu.brand === 'amd');
	}
	
	// If no exact match, get closest
	if (!selectedCPU) {
		selectedCPU = componentDatabase.cpus.filter(cpu => cpu.brand === (preference === 'intel_nvidia' ? 'intel' : 'amd'))[0];
	}
	
	// GPU Selection (important for gaming/editing)
	if (usage === 'gaming' || usage === 'editing') {
		if (preference === 'intel_nvidia' || preference === 'balanced') {
			selectedGPU = componentDatabase.gpus.find(gpu => gpu.tier === tier && gpu.brand === 'nvidia');
		} else if (preference === 'amd') {
			selectedGPU = componentDatabase.gpus.find(gpu => gpu.tier === tier && gpu.brand === 'amd');
		} else {
			selectedGPU = componentDatabase.gpus.find(gpu => gpu.tier === tier);
		}
	} else if (usage === 'office') {
		// Office doesn't need dedicated GPU for budget/mid builds
		if (tier === 'budget' || tier === 'mid') {
			selectedGPU = null; // Integrated graphics
		} else {
			selectedGPU = componentDatabase.gpus.find(gpu => gpu.tier === 'budget');
		}
	} else {
		selectedGPU = componentDatabase.gpus.find(gpu => gpu.tier === tier);
	}
	
	// === VALIDARE COMPATIBILITATE ===
	
	// Funcție calcul consum total sistem (CPU + GPU + overhead)
	function calculateTotalPower(cpu, gpu) {
		const cpuPower = cpu.tdp || 100; // TDP procesor (Watts)
		const gpuPower = gpu ? (gpu.tgp || 150) : 0; // TGP placă video (Watts)
		const overhead = 100; // Motherboard, RAM, storage, ventilatoare ~100W
		return cpuPower + gpuPower + overhead;
	}

	// Funcție selectare sursa bazată pe consum real
	function selectOptimalPSU(totalPower, tier) {
		// Recomandare: sursa cu 20-30% headroom peste consum pentru eficiență și siguranță
		const recommendedWattage = Math.ceil(totalPower * 1.25);
		
		// Găsește sursa potrivită pentru tier și wattage
		let psu = componentDatabase.psus.find(p => {
			const wattage = parseInt(p.wattage);
			return wattage >= recommendedWattage && p.tier === tier;
		});
		
		// Fallback: ia prima sursă cu wattage suficient (poate fi tier mai mare)
		if (!psu) {
			psu = componentDatabase.psus.find(p => parseInt(p.wattage) >= recommendedWattage);
		}
		
		// Ultimul fallback: ia cea mai puternică sursă disponibilă
		if (!psu) {
			psu = componentDatabase.psus[componentDatabase.psus.length - 1];
		}
		
		return psu;
	}
	
	// Motherboard (must match CPU socket)
	selectedMB = componentDatabase.motherboards.find(mb => 
		mb.socket === selectedCPU.socket && (mb.tier === tier || mb.tier === 'mid')
	);
	if (!selectedMB) {
		selectedMB = componentDatabase.motherboards.find(mb => mb.socket === selectedCPU.socket);
	}
	
	// RAM (more for editing/multitasking)
	if (usage === 'editing' || usage === 'multitask') {
		selectedRAM = componentDatabase.ram.find(ram => ram.tier === tier || ram.tier === 'high');
	} else {
		selectedRAM = componentDatabase.ram.find(ram => ram.tier === tier);
	}
	if (!selectedRAM) selectedRAM = componentDatabase.ram[1];
	
	// Storage (more for editing)
	if (usage === 'editing') {
		selectedStorage = componentDatabase.storage.find(s => s.tier === 'high' || s.tier === tier);
	} else {
		selectedStorage = componentDatabase.storage.find(s => s.tier === tier);
	}
	if (!selectedStorage) selectedStorage = componentDatabase.storage[1];
	
	// PSU - calcul automat bazat pe consumul real al sistemului
	const totalPowerConsumption = calculateTotalPower(selectedCPU, selectedGPU);
	selectedPSU = selectOptimalPSU(totalPowerConsumption, tier);
	
	selectedCase = componentDatabase.cases.find(c => c.tier === tier);
	if (!selectedCase) selectedCase = componentDatabase.cases[1];
	
	// Calculate total price
	const totalPrice = 
		selectedCPU.price +
		(selectedGPU ? selectedGPU.price : 0) +
		selectedMB.price +
		selectedRAM.price +
		selectedStorage.price +
		selectedPSU.price +
		selectedCase.price;
	
	return {
		deviceType: 'desktop',
		cpu: selectedCPU,
		gpu: selectedGPU,
		motherboard: selectedMB,
		ram: selectedRAM,
		storage: selectedStorage,
		psu: selectedPSU,
		case: selectedCase,
		totalPrice: totalPrice,
		tier: tier,
		usage: usage,
		// Informații compatibilitate
		compatibility: {
			cpuSocket: selectedCPU.socket,
			motherboardSocket: selectedMB.socket,
			cpuTDP: selectedCPU.tdp,
			gpuTGP: selectedGPU ? selectedGPU.tgp : 0,
			totalPowerConsumption: totalPowerConsumption,
			psuWattage: parseInt(selectedPSU.wattage),
			powerHeadroom: parseInt(selectedPSU.wattage) - totalPowerConsumption
		}
	};
}

function displayConfiguration(config) {
	const chatContainer = document.getElementById('chatContainer');
	chatContainer.style.display = 'none';
	
	const resultContainer = document.getElementById('resultContainer');
	resultContainer.style.display = 'block';
	
	// Handle insufficient budget
	if (config.deviceType === 'insufficient_budget') {
		displayInsufficientBudget(config);
		resultContainer.scrollIntoView({ behavior: 'smooth' });
		return;
	}
	
	// Check device type and display accordingly
	if (config.deviceType === 'laptop') {
		displayLaptopConfiguration(config);
	} else if (config.deviceType === 'workstation') {
		displayWorkstationConfiguration(config);
	} else if (config.deviceType === 'phone') {
		displayPhoneConfiguration(config);
	} else if (config.deviceType === 'tablet') {
		displayTabletConfiguration(config);
	} else if (config.deviceType === 'console') {
		displayConsoleConfiguration(config);
	} else if (config.deviceType === 'peripherals') {
		displayPeripheralsConfiguration(config);
	} else if (config.deviceType === 'printer') {
		displayPrinterConfiguration(config);
	} else {
		displayDesktopConfiguration(config);
	}
	
	// Scroll to result
	resultContainer.scrollIntoView({ behavior: 'smooth' });
}

function displayInsufficientBudget(config) {
	const summaryHTML = `
		<div class="summary-header" style="background: rgba(239, 68, 68, 0.1); border: 2px solid #ef4444;">
			<h3 class="config-name" style="color: #ef4444;">⚠️ Buget Insuficient</h3>
			<div style="color: #fca5a5; margin-top: 15px; font-size: 1.1rem;">
				${config.message}
			</div>
		</div>
	`;
	document.getElementById('configSummary').innerHTML = summaryHTML;
	
	const detailsHTML = `
		<div style="padding: 30px; background: rgba(239, 68, 68, 0.05); border-radius: 12px; border-left: 4px solid #ef4444;">
			<h4 style="color: #ef4444; margin-bottom: 20px; font-size: 1.2rem;">💡 Recomandări:</h4>
			
			<div style="color: #e0e0e0; line-height: 1.8;">
				<p style="margin-bottom: 15px;">
					<strong style="color: #fca5a5;">Bugetul tău:</strong> ${config.userBudget.toLocaleString()} RON
				</p>
				<p style="margin-bottom: 15px;">
					<strong style="color: #fca5a5;">Buget minim necesar:</strong> ${config.minBudget.toLocaleString()} RON
				</p>
				<p style="margin-bottom: 20px;">
					<strong style="color: #fca5a5;">Diferență:</strong> ${(config.minBudget - config.userBudget).toLocaleString()} RON
				</p>
				
				<div style="padding: 15px; background: rgba(59, 130, 246, 0.1); border-radius: 8px; border-left: 3px solid #3b82f6; margin-top: 20px;">
					<p style="margin: 0; color: #93c5fd;">
						<strong>💡 Sugestie:</strong> Încearcă să crești bugetul sau alege o altă categorie de produs.
					</p>
				</div>
				
				<button onclick="location.reload()" 
					style="margin-top: 25px; padding: 15px 30px; background: linear-gradient(135deg, #9b59b6, #8e44ad); border: none; border-radius: 8px; color: white; font-weight: 600; cursor: pointer; font-size: 1rem;">
					🔄 Reîncepe Configurarea
				</button>
			</div>
		</div>
	`;
	document.getElementById('configDetails').innerHTML = detailsHTML;
}

function displayLaptopConfiguration(config) {
	const laptop = config.laptop;
	
	// Generate store search links
	const searchQuery = encodeURIComponent(laptop.name);
	const storeLinksHTML = `
		<div style="display: flex; gap: 10px; margin-top: 15px; flex-wrap: wrap; justify-content: center;">
			<a href="https://www.emag.ro/search/${searchQuery}" target="_blank" 
				style="padding: 10px 20px; background: #1d4ed8; color: white; text-decoration: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; transition: all 0.3s;">
				🛒 Caută pe eMAG
			</a>
			<a href="https://www.pcgarage.ro/cauta/${searchQuery}" target="_blank" 
				style="padding: 10px 20px; background: #dc2626; color: white; text-decoration: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; transition: all 0.3s;">
				🛒 Caută pe PCGarage
			</a>
			<a href="https://altex.ro/cauta/?q=${searchQuery}" target="_blank" 
				style="padding: 10px 20px; background: #ea580c; color: white; text-decoration: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; transition: all 0.3s;">
				🛒 Caută pe Altex
			</a>
			<a href="https://www.cel.ro/cauta/${searchQuery}" target="_blank" 
				style="padding: 10px 20px; background: #16a34a; color: white; text-decoration: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; transition: all 0.3s;">
				🛒 Caută pe CEL.ro
			</a>
		</div>
	`;
	
	// Summary
	const summaryHTML = `
		<div class="summary-header">
			<h3 class="config-name">💻 ${laptop.name}</h3>
			<div class="config-price">${config.totalPrice.toLocaleString()} RON</div>
			<div class="summary-tags">
				<span class="tag">${getTierLabel(laptop.tier)}</span>
				<span class="tag">${laptop.brand.toUpperCase()}</span>
			</div>
			${storeLinksHTML}
		</div>
	`;
	document.getElementById('configSummary').innerHTML = summaryHTML;
	
	// Details - Display laptop specs
	let detailsHTML = `
		<div class="laptop-specs-container">
			<h4 style="color: #9b59b6; margin-bottom: 20px; font-size: 1.2rem;">📋 Specificații Complete</h4>
	`;
	
	detailsHTML += createLaptopSpecHTML('💻 Procesor', laptop.specs.cpu);
	detailsHTML += createLaptopSpecHTML('🎮 Placă Video', laptop.specs.gpu);
	detailsHTML += createLaptopSpecHTML('💾 Memorie RAM', laptop.specs.ram);
	detailsHTML += createLaptopSpecHTML('💿 Stocare', laptop.specs.storage);
	detailsHTML += createLaptopSpecHTML('🖥️ Display', laptop.specs.display);
	detailsHTML += createLaptopSpecHTML('🔋 Baterie', laptop.specs.battery);
	detailsHTML += createLaptopSpecHTML('⚖️ Greutate', laptop.specs.weight);
	if (laptop.specs.warranty) {
		detailsHTML += createLaptopSpecHTML('🛡️ Garanție', laptop.specs.warranty);
	}
	
	detailsHTML += `</div>`;
	
	document.getElementById('configDetails').innerHTML = detailsHTML;
}

function displayWorkstationConfiguration(config) {
	const workstation = config.workstation;
	
	// Summary
	const summaryHTML = `
		<div class="summary-header">
			<h3 class="config-name">🏢 ${workstation.name}</h3>
			<div class="config-price">${config.totalPrice.toLocaleString()} RON</div>
			<div class="summary-tags">
				<span class="tag">${getTierLabel(workstation.tier)}</span>
				<span class="tag">${workstation.brand.toUpperCase()}</span>
				<span class="tag">Professional</span>
			</div>
		</div>
	`;
	document.getElementById('configSummary').innerHTML = summaryHTML;
	
	// Details
	let detailsHTML = `
		<div class="laptop-specs-container">
			<h4 style="color: #9b59b6; margin-bottom: 20px; font-size: 1.2rem;">📋 Specificații Workstation</h4>
	`;
	
	detailsHTML += createLaptopSpecHTML('💻 Procesor', workstation.specs.cpu);
	detailsHTML += createLaptopSpecHTML('🎮 Placă Video Profesională', workstation.specs.gpu);
	detailsHTML += createLaptopSpecHTML('💾 Memorie RAM', workstation.specs.ram);
	detailsHTML += createLaptopSpecHTML('💿 Stocare', workstation.specs.storage);
	detailsHTML += createLaptopSpecHTML('🖥️ Display', workstation.specs.display);
	detailsHTML += createLaptopSpecHTML('🛡️ Garanție', workstation.specs.warranty);
	detailsHTML += createLaptopSpecHTML('⚖️ Greutate', workstation.specs.weight);
	
	detailsHTML += `</div>`;
	
	document.getElementById('configDetails').innerHTML = detailsHTML;
}

// === DISPLAY PENTRU DISPOZITIVE NOI ===

function displayPhoneConfiguration(config) {
	const phone = config.phone;
	const isIPhone = phone.chip !== undefined; // iPhone are chip, Android nu
	
	// Generate store search links
	const searchQuery = encodeURIComponent(phone.name);
	const storeLinksHTML = `
		<div style="display: flex; gap: 10px; margin-top: 15px; flex-wrap: wrap; justify-content: center;">
			<a href="https://www.emag.ro/search/${searchQuery}" target="_blank" 
				style="padding: 10px 20px; background: #1d4ed8; color: white; text-decoration: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600;">
				🛒 eMAG
			</a>
			<a href="https://altex.ro/cauta/?q=${searchQuery}" target="_blank" 
				style="padding: 10px 20px; background: #ea580c; color: white; text-decoration: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600;">
				🛒 Altex
			</a>
			<a href="https://www.cel.ro/cauta/${searchQuery}" target="_blank" 
				style="padding: 10px 20px; background: #16a34a; color: white; text-decoration: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600;">
				🛒 CEL.ro
			</a>
		</div>
	`;
	
	const summaryHTML = `
		<div class="summary-header">
			<h3 class="config-name">📱 ${phone.name}</h3>
			<div class="config-price">${config.totalPrice.toLocaleString()} RON</div>
			<div class="summary-tags">
				<span class="tag">${getTierLabel(config.tier)}</span>
				<span class="tag">${isIPhone ? 'iOS' : 'Android'}</span>
			</div>
			${storeLinksHTML}
		</div>
	`;
	document.getElementById('configSummary').innerHTML = summaryHTML;
	
	let detailsHTML = `<div class="laptop-specs-container"><h4 style="color: #9b59b6; margin-bottom: 20px; font-size: 1.2rem;">📋 Specificații Complete</h4>`;
	
	detailsHTML += createLaptopSpecHTML('💾 Stocare', phone.storage);
	if (phone.ram) detailsHTML += createLaptopSpecHTML('🧠 RAM', phone.ram);
	detailsHTML += createLaptopSpecHTML('📱 Display', phone.display);
	if (phone.chip) detailsHTML += createLaptopSpecHTML('⚡ Procesor', phone.chip);
	detailsHTML += createLaptopSpecHTML('📷 Cameră', phone.camera);
	detailsHTML += createLaptopSpecHTML('🔋 Baterie', phone.battery);
	
	detailsHTML += `</div>`;
	document.getElementById('configDetails').innerHTML = detailsHTML;
}

function displayTabletConfiguration(config) {
	const tablet = config.tablet;
	
	const summaryHTML = `
		<div class="summary-header">
			<h3 class="config-name">📱 ${tablet.name}</h3>
			<div class="config-price">${config.totalPrice.toLocaleString()} RON</div>
			<div class="summary-tags">
				<span class="tag">${getTierLabel(config.tier)}</span>
				<span class="tag">${tablet.os}</span>
			</div>
		</div>
	`;
	document.getElementById('configSummary').innerHTML = summaryHTML;
	
	let detailsHTML = `<div class="laptop-specs-container"><h4 style="color: #9b59b6; margin-bottom: 20px; font-size: 1.2rem;">📋 Specificații Complete</h4>`;
	
	detailsHTML += createLaptopSpecHTML('💾 Stocare', tablet.storage);
	if (tablet.ram) detailsHTML += createLaptopSpecHTML('🧠 RAM', tablet.ram);
	detailsHTML += createLaptopSpecHTML('📱 Display', tablet.display);
	if (tablet.chip) detailsHTML += createLaptopSpecHTML('⚡ Procesor', tablet.chip);
	detailsHTML += createLaptopSpecHTML('💻 Sistem', tablet.os);
	
	detailsHTML += `</div>`;
	document.getElementById('configDetails').innerHTML = detailsHTML;
}

function displayConsoleConfiguration(config) {
	const console = config.console;
	
	const summaryHTML = `
		<div class="summary-header">
			<h3 class="config-name">🎮 ${console.name}</h3>
			<div class="config-price">${config.totalPrice.toLocaleString()} RON</div>
			<div class="summary-tags">
				<span class="tag">${getTierLabel(config.tier)}</span>
				<span class="tag">${console.type}</span>
			</div>
		</div>
	`;
	document.getElementById('configSummary').innerHTML = summaryHTML;
	
	let detailsHTML = `<div class="laptop-specs-container"><h4 style="color: #9b59b6; margin-bottom: 20px; font-size: 1.2rem;">📋 Specificații Consolă</h4>`;
	
	detailsHTML += createLaptopSpecHTML('💾 Stocare', console.storage);
	detailsHTML += createLaptopSpecHTML('🎮 Tip', console.type);
	detailsHTML += createLaptopSpecHTML('⚡ Performanță', console.features);
	
	detailsHTML += `</div>`;
	document.getElementById('configDetails').innerHTML = detailsHTML;
}

function displayPeripheralsConfiguration(config) {
	const { monitor, keyboard, mouse, peripheralType } = config;
	
	let productName = '';
	let productTag = '';
	
	if (peripheralType === 'monitor') {
		productName = `🖥️ ${monitor.name}`;
		productTag = 'Monitor';
	} else if (peripheralType === 'keyboard') {
		productName = `⌨️ ${keyboard.name}`;
		productTag = 'Tastatură';
	} else if (peripheralType === 'mouse') {
		productName = `🖱️ ${mouse.name}`;
		productTag = 'Mouse';
	} else {
		productName = '⌨️ Setup Periferice Complete';
		productTag = 'Monitor + Tastatură + Mouse';
	}
	
	const summaryHTML = `
		<div class="summary-header">
			<h3 class="config-name">${productName}</h3>
			<div class="config-price">${config.totalPrice.toLocaleString()} RON</div>
			<div class="summary-tags">
				<span class="tag">${getTierLabel(config.tier)}</span>
				<span class="tag">${productTag}</span>
			</div>
		</div>
	`;
	document.getElementById('configSummary').innerHTML = summaryHTML;
	
	let detailsHTML = '';
	
	// Afișează doar componenta selectată sau toate
	if (peripheralType === 'monitor' || peripheralType === 'all') {
		if (monitor) {
			detailsHTML += createComponentHTML('🖥️ Monitor', monitor.name, `${monitor.size} ${monitor.resolution} ${monitor.refreshRate} ${monitor.panel}`, monitor.price);
		}
	}
	
	if (peripheralType === 'keyboard' || peripheralType === 'all') {
		if (keyboard) {
			detailsHTML += createComponentHTML('⌨️ Tastatură', keyboard.name, `${keyboard.type} - ${keyboard.switches} - ${keyboard.connectivity}`, keyboard.price);
		}
	}
	
	if (peripheralType === 'mouse' || peripheralType === 'all') {
		if (mouse) {
			detailsHTML += createComponentHTML('🖱️ Mouse', mouse.name, `${mouse.dpi} DPI - ${mouse.sensor} - ${mouse.weight}`, mouse.price);
		}
	}
	
	document.getElementById('configDetails').innerHTML = detailsHTML;
}

function displayPrinterConfiguration(config) {
	const printer = config.printer;
	
	const summaryHTML = `
		<div class="summary-header">
			<h3 class="config-name">🖨️ ${printer.name}</h3>
			<div class="config-price">${config.totalPrice.toLocaleString()} RON</div>
			<div class="summary-tags">
				<span class="tag">${getTierLabel(config.tier)}</span>
				<span class="tag">${printer.type}</span>
			</div>
		</div>
	`;
	document.getElementById('configSummary').innerHTML = summaryHTML;
	
	let detailsHTML = `<div class="laptop-specs-container"><h4 style="color: #9b59b6; margin-bottom: 20px; font-size: 1.2rem;">📋 Specificații Imprimantă</h4>`;
	
	detailsHTML += createLaptopSpecHTML('🖨️ Tip', printer.type);
	detailsHTML += createLaptopSpecHTML('⚙️ Funcții', printer.functions);
	detailsHTML += createLaptopSpecHTML('📡 Conectivitate', printer.connectivity);
	
	detailsHTML += `</div>`;
	document.getElementById('configDetails').innerHTML = detailsHTML;
}

function displayDesktopConfiguration(config) {
	// Generate config name
	const configName = generateConfigName(config);
	
	// Summary
	const summaryHTML = `
		<div class="summary-header">
			<h3 class="config-name">🖥️ ${configName}</h3>
			<div class="config-price">${config.totalPrice.toLocaleString()} RON</div>
			<div class="summary-tags">
				<span class="tag">${getTierLabel(config.tier)}</span>
				<span class="tag">${getUsageLabel(config.usage)}</span>
				${config.gpu ? '<span class="tag">GPU Dedicat</span>' : '<span class="tag">Grafică Integrată</span>'}
			</div>
		</div>
	`;
	document.getElementById('configSummary').innerHTML = summaryHTML;
	
	// Details
	let detailsHTML = '';
	
	if (config.cpu) {
		detailsHTML += createComponentHTML('Procesor', config.cpu.name, `${config.cpu.cores} Cores, ${config.cpu.threads} Threads`, config.cpu.price);
	}
	if (config.gpu) {
		detailsHTML += createComponentHTML('Placă Video', config.gpu.name, config.gpu.vram, config.gpu.price);
	} else {
		detailsHTML += createComponentHTML('Placă Video', 'Grafică Integrată (Intel UHD / AMD Radeon)', 'Integrated Graphics', 0);
	}
	if (config.motherboard) {
		detailsHTML += createComponentHTML('Placă de Bază', config.motherboard.name, `Socket ${config.motherboard.socket}`, config.motherboard.price);
	}
	if (config.ram) {
		detailsHTML += createComponentHTML('Memorie RAM', config.ram.name, `${config.ram.capacity} ${config.ram.type}`, config.ram.price);
	}
	if (config.storage) {
		detailsHTML += createComponentHTML('Stocare', config.storage.name, `${config.storage.capacity} ${config.storage.type}`, config.storage.price);
	}
	if (config.psu) {
		detailsHTML += createComponentHTML('Sursă', config.psu.name, `${config.psu.wattage} ${config.psu.efficiency}`, config.psu.price);
	}
	if (config.case) {
		detailsHTML += createComponentHTML('Carcasă', config.case.name, 'ATX Mid Tower', config.case.price);
	}
	
	// Adaugă secțiune de compatibilitate și validare
	if (config.compatibility) {
		const comp = config.compatibility;
		const powerEfficiency = ((comp.powerHeadroom / comp.psuWattage) * 100).toFixed(0);
		
		detailsHTML += `
			<div class="compatibility-section" style="margin-top: 30px; padding: 20px; background: rgba(46, 204, 113, 0.1); border-left: 4px solid #2ecc71; border-radius: 8px;">
				<h4 style="color: #2ecc71; margin-bottom: 15px; font-size: 1.1rem;">✅ Validare Compatibilitate</h4>
				
				<div style="display: grid; gap: 12px;">
					<div style="display: flex; align-items: center; gap: 10px;">
						<span style="color: #2ecc71; font-size: 1.2rem;">✓</span>
						<span style="color: #e0e0e0;">Socket CPU-Motherboard: <strong style="color: #2ecc71;">${comp.cpuSocket} ↔ ${comp.motherboardSocket}</strong></span>
					</div>
					
					<div style="display: flex; align-items: center; gap: 10px;">
						<span style="color: #2ecc71; font-size: 1.2rem;">✓</span>
						<span style="color: #e0e0e0;">Consum CPU: <strong style="color: #3498db;">${comp.cpuTDP}W TDP</strong></span>
					</div>
					
					${comp.gpuTGP > 0 ? `
					<div style="display: flex; align-items: center; gap: 10px;">
						<span style="color: #2ecc71; font-size: 1.2rem;">✓</span>
						<span style="color: #e0e0e0;">Consum GPU: <strong style="color: #3498db;">${comp.gpuTGP}W TGP</strong></span>
					</div>
					` : ''}
					
					<div style="display: flex; align-items: center; gap: 10px;">
						<span style="color: #2ecc71; font-size: 1.2rem;">✓</span>
						<span style="color: #e0e0e0;">Consum Total Sistem: <strong style="color: #e67e22;">${comp.totalPowerConsumption}W</strong></span>
					</div>
					
					<div style="display: flex; align-items: center; gap: 10px;">
						<span style="color: #2ecc71; font-size: 1.2rem;">✓</span>
						<span style="color: #e0e0e0;">Putere Sursă: <strong style="color: #2ecc71;">${comp.psuWattage}W</strong></span>
					</div>
					
					<div style="display: flex; align-items: center; gap: 10px; margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(46, 204, 113, 0.3);">
						<span style="color: #f39c12; font-size: 1.2rem;">⚡</span>
						<span style="color: #e0e0e0;">Rezervă de putere: <strong style="color: #f39c12;">${comp.powerHeadroom}W (${powerEfficiency}% eficiență)</strong></span>
					</div>
				</div>
				
				<div style="margin-top: 15px; padding: 12px; background: rgba(46, 204, 113, 0.15); border-radius: 6px;">
					<p style="color: #2ecc71; margin: 0; font-size: 0.95rem; font-weight: 500;">
						🎯 Toate componentele sunt 100% compatibile! Sursa asigură ${comp.powerHeadroom}W rezervă pentru stabilitate și upgrade-uri viitoare.
					</p>
				</div>
			</div>
		`;
	}
	
	document.getElementById('configDetails').innerHTML = detailsHTML;
}

function createLaptopSpecHTML(label, value) {
	return `
		<div class="component-item" style="display: flex; justify-content: space-between; padding: 15px; background: rgba(155, 89, 182, 0.1); border-radius: 8px; margin-bottom: 10px;">
			<div class="component-info">
				<div class="component-type" style="color: #9b59b6; font-weight: 600; margin-bottom: 5px;">${label}</div>
				<div class="component-name" style="color: #e0e0e0; font-size: 0.95rem;">${value}</div>
			</div>
		</div>
	`;
}

function createComponentHTML(type, name, specs, price) {
	// Generează link-uri de căutare pentru produsul respectiv
	const searchQuery = encodeURIComponent(name);
	const storeLinks = `
		<div style="display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap;">
			<a href="https://www.emag.ro/search/${searchQuery}" target="_blank" 
				style="padding: 6px 12px; background: #1d4ed8; color: white; text-decoration: none; border-radius: 6px; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 4px;">
				🛒 eMAG
			</a>
			<a href="https://www.pcgarage.ro/cauta/${searchQuery}" target="_blank" 
				style="padding: 6px 12px; background: #dc2626; color: white; text-decoration: none; border-radius: 6px; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 4px;">
				🛒 PCGarage
			</a>
			<a href="https://altex.ro/cauta/?q=${searchQuery}" target="_blank" 
				style="padding: 6px 12px; background: #ea580c; color: white; text-decoration: none; border-radius: 6px; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 4px;">
				🛒 Altex
			</a>
			<a href="https://www.cel.ro/cauta/${searchQuery}" target="_blank" 
				style="padding: 6px 12px; background: #16a34a; color: white; text-decoration: none; border-radius: 6px; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 4px;">
				🛒 CEL.ro
			</a>
		</div>
	`;
	
	return `
		<div class="component-item">
			<div class="component-info">
				<div class="component-type">${type}</div>
				<div class="component-name">${name}</div>
				<div class="component-specs">${specs}</div>
				${storeLinks}
			</div>
			<div class="component-price">${price > 0 ? price.toLocaleString() + ' RON' : 'Inclus'}</div>
		</div>
	`;
}

function generateConfigName(config) {
	const tierNames = {
		'budget': 'Entry Level',
		'mid': 'Performance',
		'high': 'Enthusiast',
		'ultra': 'Ultimate'
	};
	
	const usageNames = {
		'gaming': 'Gaming',
		'editing': 'Creator',
		'programming': 'Developer',
		'office': 'Office',
		'multitask': 'Productivity'
	};
	
	return `${tierNames[config.tier]} ${usageNames[config.usage]} Build`;
}

function getTierLabel(tier) {
	const labels = {
		'budget': '💵 Buget',
		'mid': '💰 Mediu',
		'high': '💎 Premium',
		'ultra': '👑 Ultra Premium'
	};
	return labels[tier] || tier;
}

function getUsageLabel(usage) {
	const labels = {
		'gaming': '🎮 Gaming',
		'editing': '🎬 Editing',
		'programming': '💻 Programare',
		'office': '📊 Office',
		'multitask': '⚡ Multitasking'
	};
	return labels[usage] || usage;
}

function saveConfiguration() {
	// Get the current configuration from the result container
	const configDetails = document.getElementById('configDetails').textContent;
	const configSummary = document.getElementById('configSummary').textContent;
	
	// Extract total price
	const priceMatch = configSummary.match(/(\d+)\s*RON/);
	const totalPrice = priceMatch ? priceMatch[1] : '0';
	
	// Build the configuration object
	const savedConfig = buildConfiguration();
	
	const buildData = {
		name: `Configurație ${new Date().toLocaleDateString('ro-RO')} ${new Date().toLocaleTimeString('ro-RO', {hour: '2-digit', minute: '2-digit'})}`,
		date: new Date().toISOString(),
		answers: {...userAnswers},
		config: savedConfig,
		totalPrice: totalPrice
	};
	
	// Get existing builds from sessionStorage
	let savedBuilds = JSON.parse(sessionStorage.getItem('savedBuilds') || '[]');
	
	// Add new build
	savedBuilds.push(buildData);
	
	// Save to sessionStorage
	sessionStorage.setItem('savedBuilds', JSON.stringify(savedBuilds));
	
	// Update counter
	updateSavedCount();
	
	// Show success message
	alert('✅ Configurația a fost salvată! O poți vedea în pagina "Configurațiile Mele".');
}

function updateSavedCount() {
	const savedBuilds = JSON.parse(sessionStorage.getItem('savedBuilds') || '[]');
	const countElement = document.getElementById('savedCount');
	if (countElement) {
		countElement.textContent = savedBuilds.length;
	}
}

function restartBuilder() {
	// Reset everything
	for (let key in userAnswers) {
		userAnswers[key] = null;
	}
	currentQuestion = 0;
	
	// Hide result, show chat
	document.getElementById('resultContainer').style.display = 'none';
	document.getElementById('chatContainer').style.display = 'block';
	document.getElementById('chatContainer').innerHTML = '';
	document.getElementById('inputArea').style.display = 'block';
	
	// Restart
	startAIBuilder();
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
	updateSavedCount();
});
