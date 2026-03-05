/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * STORE-PRODUCTS.JS - Product Catalog Data
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * PURPOSE:
 * Central product database for the PcLab Store containing all product information
 * including specifications, pricing, reviews, and rich descriptions.
 * 
 * ARCHITECTURE PATTERN: Data-Only Module
 * - Pure data structure (no functions or logic)
 * - Array of product objects
 * - Consumed by store pages via script includes
 * 
 * DATA STRUCTURE:
 * Each product object contains:
 * - Basic Info: id, name, category, price, oldPrice, image, badge
 * - Ratings: rating (1-5), reviewCount
 * - Specifications: specs array (quick facts), technicalSpecs object (detailed)
 * - Descriptions: description (short), fullDescription (HTML), features array
 * - Inventory: stock (quantity available), warranty
 * - Social Proof: reviews array with verified purchases
 * 
 * CATEGORIES:
 * - cpu: Processors ()
 * - gpu: Graphics Cards
 * - (extensible for motherboard, ram, storage, psu, etc.)
 * 
 * USAGE EXAMPLE:
 * ```javascript
 * // Find product by ID
 * const product = products.find(p => p.id === 'cpu-001');
 * 
 * // Filter by category
 * const gpus = products.filter(p => p.category === 'gpu');
 * 
 * // Render product card
 * products.forEach(product => {
 *   const card = createProductCard(product);
 *   document.getElementById('products').appendChild(card);
 * });
 * ```
 * 
 * FUTURE ENHANCEMENTS:
 * - Move to database (PostgreSQL products table)
 * - Dynamic loading via API (php/get-products.php already exists)
 * - Image CDN integration for performance
 * - Real-time stock updates via WebSocket
 * - Product search/filter functions
 * 
 * MAINTAINING THIS FILE:
 * - Keep IDs unique and consistent (referenced in cart, orders)
 * - Update prices regularly
 * - Add new products at end of array for stable indices
 * - Ensure all required fields present for each product
 * - HTML in fullDescription must be safe (no user input)
 * 
 * ═══════════════════════════════════════════════════════════════════════════════
 */

/**
 * PRODUCTS ARRAY - Complete Product Catalog
 * ───────────────────────────────────────────────────────────────────────────────
 * 
 * This array is the single source of truth for all product data in the store.
 * Pages reference this data for:
 * - Product listings (store.html)
 * - Product detail pages (product.html)
 * - Search/filter functionality
 * - Cart price lookups
 * - PC builder component selection
 */
const products = [
	{
		id: 'cpu-001',
		name: 'AMD Ryzen 9 7950X3D',
		category: 'cpu',
		price: 3299,
		oldPrice: 3699,
		image: 'https://images.unsplash.com/photo-1555680202-c77f97f98e3e?w=400',
		badge: 'stock',
		rating: 4.9,
		reviewCount: 342,
		specs: [
			'16 Cores, 32 Threads',
			'Clock: 4.2 GHz (Boost 5.7 GHz)',
			'Cache: 128MB L3 (3D V-Cache)',
			'TDP: 120W, Socket AM5'
		],
		description: 'The most powerful processor for gaming and content creation. 3D V-Cache technology delivers exceptional gaming performance.',
		fullDescription: `
			<h3>About the Product</h3>
			<p>AMD Ryzen 9 7950X3D is AMD's flagship processor for gaming and productivity. 
			With innovative 3D V-Cache technology, this processor offers unmatched gaming performance, 
			even surpassing the fastest Intel processors in most AAA games.</p>
			
			<h3>Key Features</h3>
			<ul>
				<li><strong>16 Cores and 32 Threads</strong> - Raw power for multitasking and professional applications</li>
				<li><strong>3D V-Cache</strong> - 128MB L3 cache for exceptional gaming performance</li>
				<li><strong>Zen 4 Architecture</strong> - Next-generation efficiency and performance</li>
				<li><strong>Boost up to 5.7 GHz</strong> - High frequencies for single-thread performance</li>
				<li><strong>DDR5 and PCIe 5.0 Support</strong> - Compatibility with the latest technologies</li>
			</ul>
			
			<h3>Gaming Performance</h3>
			<p>3D V-Cache technology adds 64MB of extra cache, resulting in up to 15% increases 
			in gaming performance compared to standard processors. It's the perfect choice for gaming 
			at 1440p and 4K with ultra-high frame rates.</p>
			
			<h3>Productivity</h3>
			<p>With 16 cores and 32 threads, this processor excels in content creation applications, 
			3D rendering, video editing, streaming, and code compilation. It's the perfect choice for 
			content creators and professionals.</p>
		`,
		features: [
			'3D V-Cache technology for extreme gaming',
			'Next-gen Zen 4 architecture',
			'PCIe 5.0 and DDR5 support',
			'Improved energy efficiency',
			'Cooler included: No (high-end cooler recommended)',
			'TDP: 120W (PPT: 162W)',
			'AM5 Socket (compatible with X670E/B650 motherboards)'
		],
		technicalSpecs: {
			'Manufacturer': 'AMD',
			'Series': 'Ryzen 9 7000X3D',
			'Core Count': '16',
			'Thread Count': '32',
			'Base Clock': '4.2 GHz',
			'Boost Clock': '5.7 GHz',
			'L2 Cache': '16MB',
			'L3 Cache': '128MB (with 3D V-Cache)',
			'TDP': '120W',
			'Socket': 'AM5',
			'Manufacturing Process': '5nm + 6nm',
			'Supported Memory': 'DDR5-5200',
			'PCIe': 'Gen 5.0',
			'Cooler Included': 'No',
			'Integrated Graphics': 'AMD Radeon Graphics'
		},
		stock: 15,
		warranty: '3 years manufacturer warranty',
		reviews: [
			{
				author: 'Alex M.',
				rating: 5,
				date: '2024-11-15',
				text: 'Best gaming processor I\'ve ever had! Games run incredibly with this CPU.',
				verified: true
			},
			{
				author: 'Maria P.',
				rating: 5,
				date: '2024-11-10',
				text: 'Perfect for streaming and video editing. Excellent performance in all applications.',
				verified: true
			},
			{
				author: 'John D.',
				rating: 4,
				date: '2024-11-05',
				text: 'Very good processor, but requires a performant cooler. Temperatures can rise quickly.',
				verified: true
			}
		]
	},
	{
		id: 'gpu-001',
		name: 'NVIDIA GeForce RTX 4090 Gaming OC',
		category: 'gpu',
		price: 9499,
		oldPrice: 10299,
		image: 'https://images.unsplash.com/photo-1591488320449-011701bb6704?w=400',
		badge: 'promo',
		rating: 4.8,
		reviewCount: 567,
		specs: [
			'24GB GDDR6X',
			'Boost Clock: 2.58 GHz',
			'CUDA Cores: 16384',
			'Ray Tracing Gen 3, DLSS 3.5'
		],
		description: 'Supreme graphics card for 4K gaming, rendering and AI. Unmatched performance in any application.',
		fullDescription: `
			<h3>Supreme Gaming Power</h3>
			<p>NVIDIA GeForce RTX 4090 is the most powerful graphics card on the market, delivering 
			incredible performance in 4K gaming, ray tracing, and professional applications. With Ada Lovelace architecture, 
			this graphics card redefines the limits of what's possible in gaming and content creation.</p>
			
			<h3>Premium Features</h3>
			<ul>
				<li><strong>24GB GDDR6X</strong> - Abundant memory for 4K and 8K textures</li>
				<li><strong>16384 CUDA Cores</strong> - Massive computing power for any task</li>
				<li><strong>DLSS 3.5</strong> - AI technology for frame generation and super resolution</li>
				<li><strong>Ray Tracing Gen 3</strong> - Realistic lighting with double the performance vs previous gen</li>
				<li><strong>AV1 Encoding</strong> - High-quality streaming and recording</li>
			</ul>
			
			<h3>4K Gaming at 144Hz+</h3>
			<p>RTX 4090 is the only graphics card capable of running all modern games at max settings 
			in 4K with frame rates exceeding 100 FPS. With DLSS 3.5, you can even reach 200+ FPS in many games.</p>
			
			<h3>Professional Content Creation</h3>
			<p>Perfect for 3D rendering in Blender, 8K video editing in DaVinci Resolve, and AI/Machine Learning. 
			This graphics card dramatically accelerates content creator workflows.</p>
			
			<h3>Superior Cooling</h3>
			<p>The 3-fan cooling system ensures low temperatures even under intensive loads. 
			The quiet design delivers maximum performance without annoying noise.</p>
		`,
		features: [
			'4K gaming with ultra-fluid Ray Tracing',
			'DLSS 3.5 with Frame Generation and Ray Reconstruction',
			'Advanced cooling with 3 premium fans',
			'RGB Fusion 2.0 synchronized',
			'Premium metal backplate for stability',
			'Power consumption: 450W (Recommended PSU: 850W+)',
			'Connectivity: 3x DisplayPort 1.4a, 1x HDMI 2.1',
			'Support for 4 simultaneous monitors'
		],
		technicalSpecs: {
			'Manufacturer': 'NVIDIA',
			'Chipset': 'GeForce RTX 4090',
			'Architecture': 'Ada Lovelace',
			'CUDA Cores': '16384',
			'Tensor Cores': 'Gen 4',
			'RT Cores': 'Gen 3',
			'Memory': '24GB GDDR6X',
			'Memory Interface': '384-bit',
			'Boost Clock': '2580 MHz',
			'Memory Bandwidth': '1008 GB/s',
			'TDP': '450W',
			'Power Connectors': '1x 16-pin (PCIe 5.0)',
			'Video Outputs': '3x DisplayPort 1.4a, 1x HDMI 2.1',
			'Ray Tracing': 'Yes, Gen 3',
			'DLSS': 'Yes, version 3.5',
			'Dimensions': '336 x 140 x 61 mm',
			'Slots occupied': '3.5',
			'Recommended PSU': '850W+'
		},
		stock: 8,
		warranty: '3 years manufacturer warranty',
		reviews: [
			{
				author: 'Michael S.',
				rating: 5,
				date: '2024-11-20',
				text: 'Absolutely phenomenal! 4K gaming at max settings with over 120 FPS. Worth every penny.',
				verified: true
			},
			{
				author: 'Diana R.',
				rating: 5,
				date: '2024-11-18',
				text: 'Perfect for 3D rendering. Render times cut in half compared to 3090 Ti.',
				verified: true
			},
			{
				author: 'Andrew C.',
				rating: 5,
				date: '2024-11-12',
				text: 'The best graphics card I\'ve ever had. Ray tracing at playable FPS!',
				verified: true
			},
			{
				author: 'Christina V.',
				rating: 4,
				date: '2024-11-08',
				text: 'Extraordinary, but very large. Make sure your case can accommodate it.',
				verified: true
			}
		]
	}
];

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * SUMMARY: PRODUCT DATA STRUCTURE PHILOSOPHY
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * This file represents a TRANSITION STATE between hardcoded data and full
 * database integration. Benefits of current approach:
 * 
 * ADVANTAGES:
 * - Zero database overhead during development
 * - Easy to edit/test without SQL knowledge
 * - Fast page loads (no API calls needed)
 * - Works offline
 * - Searchable/filterable with Array. prototype methods
 * 
 * DISADVANTAGES:
 * - No real-time updates
 * - All products loaded even if only showing few
 * - Manual synchronization across environments
 * - No admin panel for non-technical updates
 * 
 * MIGRATION PATH TO DATABASE:
 * 1. Create products table in PostgreSQL
 * 2. Seed database with this array data
 * 3. Build php/products/index.php API endpoint
 * 4. Update store pages to fetch from API
 * 5. Keep this file as fallback/offline data
 * 
 * KEY INSIGHT:
 * Starting with static data allows rapid iteration on UI/UX without
 * backend complexity. Database integration can wait until product catalog
 * exceeds ~50 items or requires frequent updates.
 * 
 * ═══════════════════════════════════════════════════════════════════════════════
 */
