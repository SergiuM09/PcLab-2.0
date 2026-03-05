--
-- PostgreSQL database dump
--

\restrict XhhgY5yLmPwqNdtEnrekPCE4J780nrOqIHo8naqTyScl12gwtHWVdJAhiUBuifN

-- Dumped from database version 18.2
-- Dumped by pg_dump version 18.2

-- Started on 2026-02-22 19:58:51

-- ============================================================================
-- PC BUILDER E-COMMERCE WEBSITE - DATABASE SCHEMA
-- ============================================================================
--
-- PURPOSE:
-- This database stores all data for a PC building and e-commerce platform
-- including user accounts, product catalog, shopping carts, orders, PC builds,
-- service appointments, and job applications.
--
-- DATABASE ARCHITECTURE - 4 SCHEMAS:
-- The database uses schema-based organization to logically separate different
-- business domains. Think of schemas as folders that organize related tables.
--
-- 1. ACCOUNTS SCHEMA (accounts.*)
--    User management, authentication, shopping carts, orders, wishlists
--    Tables: users, carts, cart_items, orders, order_items, wishlist_items
--
-- 2. STORE SCHEMA (store.*)
--    Product catalog with specifications, features, reviews, and technical data
--    Tables: products, product_specs, product_features, product_reviews, technical_specs
--
-- 3. SERVICE SCHEMA (service.*)
--    PC build configurations, service tickets, and technician appointments
--    Tables: pc_builds, pc_build_items, tickets, appointments
--
-- 4. PUBLIC SCHEMA (public.*)
--    General data not tied to specific domains (contact messages, job applications)
--    Tables: contact_messages, job_applications
--
-- WHY USE SCHEMAS?
-- - Prevents naming conflicts (store.products vs service.products could coexist)
-- - Organizes tables by business domain (easier to understand and maintain)
-- - Allows schema-level permissions (grant access to entire schema)
-- - Improves clarity in large applications
--
-- KEY RELATIONSHIPS:
-- - Users (accounts.users) → Carts (accounts.carts) [1:1]
-- - Users → Orders (accounts.orders) [1:many]
-- - Users → PC Builds (service.pc_builds) [1:many]
-- - Products (store.products) → Cart Items (accounts.cart_items) [1:many]
-- - Products → Order Items (accounts.order_items) [1:many]
-- - Products → PC Build Items (service.pc_build_items) [1:many]
-- - Tickets (service.tickets) → Appointments (service.appointments) [1:1]
-- - Users (technicians) → Appointments [1:many]
--
-- USER ROLES:
-- - customer: Default role, can shop and build PCs
-- - technician: Can view and manage assigned service appointments
-- - admin: Full access to manage products, users, orders, and applications
--
-- SECURITY FEATURES:
-- - Password hashing (bcrypt) handled in PHP, not stored plain text
-- - Foreign key constraints enforce referential integrity
-- - Cascading deletes remove orphaned records (e.g., delete user → delete their carts)
-- - Check constraints validate data (e.g., quantity > 0, total >= 0)
--
-- TO RESTORE THIS DATABASE:
-- 1. Install PostgreSQL 18.2 or later
-- 2. Create database: CREATE DATABASE postgres;
-- 3. Run this file: psql -U postgres -d postgres -f pg_db_1.sql
-- 4. Update php/db-config.php with your database credentials
--
-- ============================================================================

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

-- ============================================================================
-- SCHEMA CREATION
-- ============================================================================
-- Create the four logical schemas to organize tables by business domain

--
-- TOC entry 6 (class 2615 OID 16418)
-- Name: accounts; Type: SCHEMA; Schema: -; Owner: postgres
--
-- ACCOUNTS SCHEMA: User authentication, shopping carts, orders, and wishlists

CREATE SCHEMA accounts;


ALTER SCHEMA accounts OWNER TO postgres;

--
-- TOC entry 7 (class 2615 OID 16419)
-- Name: service; Type: SCHEMA; Schema: -; Owner: postgres
--
-- SERVICE SCHEMA: PC builds, service tickets, and technician appointments

CREATE SCHEMA service;


ALTER SCHEMA service OWNER TO postgres;

--
-- TOC entry 8 (class 2615 OID 16420)
-- Name: store; Type: SCHEMA; Schema: -; Owner: postgres
--
-- STORE SCHEMA: Product catalog with specs, features, and reviews

CREATE SCHEMA store;


ALTER SCHEMA store OWNER TO postgres;

SET default_tablespace = '';

SET default_table_access_method = heap;

-- ============================================================================
-- ACCOUNTS SCHEMA TABLES
-- ============================================================================
-- Tables for user management, shopping, and order processing

--
-- TOC entry 226 (class 1259 OID 16421)
-- Name: cart_items; Type: TABLE; Schema: accounts; Owner: postgres
--
-- CART_ITEMS: Items added to a user's shopping cart
-- Each row represents one product in a cart with its quantity and price
-- This is a junction table linking carts to products (many-to-many relationship)
--
-- FIELDS:
-- - cart_id: References the user's cart (foreign key to accounts.carts)
-- - product_id: The product being added (foreign key to store.products)
-- - quantity: How many units of this product (must be > 0)
-- - unit_price: Price per unit at the time of adding (captured for price consistency)
--
-- WHY STORE unit_price?
-- Product prices can change over time. We capture the price when added to cart
-- so the customer sees consistent pricing during their session.

CREATE TABLE accounts.cart_items (
    cart_id integer NOT NULL,
    product_id integer NOT NULL,
    quantity integer NOT NULL,
    unit_price numeric(10,2) NOT NULL,
    CONSTRAINT cart_items_quantity_check CHECK ((quantity > 0))
);


ALTER TABLE accounts.cart_items OWNER TO postgres;

--
-- TOC entry 227 (class 1259 OID 16429)
-- Name: carts; Type: TABLE; Schema: accounts; Owner: postgres
--
-- CARTS: Shopping cart (one per user)
-- Each logged-in user has exactly one cart (1:1 relationship with users)
-- The cart persists across sessions until checked out or cleared
--
-- FIELDS:
-- - id: Primary key (auto-incremented)
-- - user_id: The owner of this cart (foreign key to accounts.users)
-- - updated_at: Last modification time (updates when items added/removed)
--
-- CART LIFECYCLE:
-- 1. Created when user adds first item to cart (php/cart/index.php)
-- 2. Updated when user adds/removes/updates items
-- 3. Cleared when order is placed (php/orders/place.php)
-- 4. Deleted when user account is deleted (CASCADE)

CREATE TABLE accounts.carts (
    id integer NOT NULL,
    user_id integer,
    updated_at timestamp with time zone DEFAULT now()
);


ALTER TABLE accounts.carts OWNER TO postgres;

--
-- TOC entry 228 (class 1259 OID 16434)
-- Name: carts_id_seq; Type: SEQUENCE; Schema: accounts; Owner: postgres
--

CREATE SEQUENCE accounts.carts_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE accounts.carts_id_seq OWNER TO postgres;

--
-- TOC entry 5077 (class 0 OID 0)
-- Dependencies: 228
-- Name: carts_id_seq; Type: SEQUENCE OWNED BY; Schema: accounts; Owner: postgres
--

ALTER SEQUENCE accounts.carts_id_seq OWNED BY accounts.carts.id;


--
-- TOC entry 229 (class 1259 OID 16435)
-- Name: order_items; Type: TABLE; Schema: accounts; Owner: postgres
--
-- ORDER_ITEMS: Products included in a completed order
-- Similar to cart_items, but for finalized orders (immutable after creation)
-- This table creates a permanent record of what was purchased
--
-- FIELDS:
-- - order_id: The order this item belongs to (foreign key to accounts.orders)
-- - product_id: The product purchased (foreign key to store.products)
-- - quantity: How many units were ordered (must be > 0)
-- - unit_price: Price per unit at time of order (for historical accuracy)
-- - product_name_snapshot: Product name captured at order time
--
-- WHY SNAPSHOT product_name?
-- Products can be renamed or deleted. We capture the name at order time
-- so order history always shows what the customer actually bought.
-- Example: "RTX 4090" might be renamed to "RTX 4090 (Legacy)" later

CREATE TABLE accounts.order_items (
    order_id integer NOT NULL,
    product_id integer NOT NULL,
    quantity integer NOT NULL,
    unit_price numeric(10,2) NOT NULL,
    product_name_snapshot character varying(255) NOT NULL,
    CONSTRAINT order_items_quantity_check CHECK ((quantity > 0))
);


ALTER TABLE accounts.order_items OWNER TO postgres;

--
-- TOC entry 230 (class 1259 OID 16444)
-- Name: orders; Type: TABLE; Schema: accounts; Owner: postgres
--
-- ORDERS: Customer purchase records
-- Created when user completes checkout (php/orders/place.php)
-- Each order contains one or more order_items
--
-- FIELDS:
-- - id: Primary key (auto-incremented)
-- - user_id: The customer who placed the order (foreign key to accounts.users)
-- - status: Order processing stage (pending → processing → shipped → delivered)
-- - total: Total order amount in currency (captured for easy reporting)
-- - created_at: When the order was placed (timestamp for order history)
--
-- ORDER STATUS WORKFLOW:
-- 1. pending: Order just placed, payment pending
-- 2. processing: Payment confirmed, preparing for shipment
-- 3. shipped: Package sent to customer
-- 4. delivered: Customer received the order
-- 5. cancelled: Order was cancelled (not implemented yet)
--
-- Admin can update status via php/admin/orders.php

CREATE TABLE accounts.orders (
    id integer NOT NULL,
    user_id integer,
    status character varying(50) DEFAULT 'pending'::character varying,
    total numeric(12,2) NOT NULL,
    created_at timestamp with time zone DEFAULT now(),
    CONSTRAINT orders_total_check CHECK ((total >= (0)::numeric))
);


ALTER TABLE accounts.orders OWNER TO postgres;

--
-- TOC entry 231 (class 1259 OID 16452)
-- Name: orders_id_seq; Type: SEQUENCE; Schema: accounts; Owner: postgres
--

CREATE SEQUENCE accounts.orders_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE accounts.orders_id_seq OWNER TO postgres;

--
-- TOC entry 5078 (class 0 OID 0)
-- Dependencies: 231
-- Name: orders_id_seq; Type: SEQUENCE OWNED BY; Schema: accounts; Owner: postgres
--

ALTER SEQUENCE accounts.orders_id_seq OWNED BY accounts.orders.id;


--
-- TOC entry 232 (class 1259 OID 16453)
-- Name: users; Type: TABLE; Schema: accounts; Owner: postgres
--
-- USERS: User accounts for authentication and authorization
-- This is the central table for all user data and access control
-- Every user has one row here, regardless of role (customer, technician, admin)
--
-- FIELDS:
-- - id: Primary key (auto-incremented), used in foreign keys throughout the system
-- - email: User's email address (UNIQUE, used for login and communication)
-- - password_hash: Bcrypt hash of the password (NEVER store plain text passwords!)
-- - role: User's access level (customer | technician | admin)
-- - created_at: Account creation timestamp (for analytics and account age)
--
-- USER ROLES EXPLAINED:
-- 1. CUSTOMER (default role)
--    - Can browse products and add to cart
--    - Can place orders and view order history
--    - Can save PC build configurations
--    - Can book assembly/repair services
--    Assigned by: php/auth/register.php (default for all signups)
--
-- 2. TECHNICIAN
--    - All customer privileges
--    - Can view assigned service appointments
--    - Can update appointment status
--    Assigned by: Admin via php/admin/users.php
--
-- 3. ADMIN
--    - Full system access
--    - Can manage products (add, edit, delete)
--    - Can change user roles
--    - Can view all orders and appointments
--    - Can manage job applications
--    Assigned by: Admin via php/admin/users.php or manually in database
--
-- PASSWORD SECURITY:
-- Passwords are hashed using PHP's password_hash() function (bcrypt algorithm)
-- Example: 'Parola123' becomes '$2y$10$...' (60 characters)
-- Bcrypt automatically handles salting and is resistant to brute-force attacks
-- Verification: password_verify($input, $hash) in php/auth/login.php
--
-- EMAIL UNIQUENESS:
-- Email is the username for login. Each email can only have one account.
-- Duplicate check in php/auth/register.php before creating account
--
-- ANSWER TO YOUR QUESTION:
-- When you sign up as admin or technician, a user IS created in this table!
-- The signup form (auth/signup.html) defaults to 'customer' role
-- To create admin/technician accounts, an existing admin must:
-- 1. User signs up normally (gets customer role)
-- 2. Admin logs in and goes to user management (php/admin/users.php)
-- 3. Admin changes the user's role to technician or admin
--
-- To check if user exists: SELECT * FROM accounts.users WHERE email = 'usertest1234@yahoo.com';

CREATE TABLE accounts.users (
    id integer NOT NULL,
    email character varying(255) NOT NULL,
    password_hash text NOT NULL,
    role character varying(50) DEFAULT 'customer'::character varying,
    created_at timestamp with time zone DEFAULT now()
);


ALTER TABLE accounts.users OWNER TO postgres;

--
-- TOC entry 233 (class 1259 OID 16463)
-- Name: users_id_seq; Type: SEQUENCE; Schema: accounts; Owner: postgres
--

CREATE SEQUENCE accounts.users_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE accounts.users_id_seq OWNER TO postgres;

--
-- TOC entry 5079 (class 0 OID 0)
-- Dependencies: 233
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: accounts; Owner: postgres
--

ALTER SEQUENCE accounts.users_id_seq OWNED BY accounts.users.id;


--
-- TOC entry 234 (class 1259 OID 16464)
-- Name: wishlist_items; Type: TABLE; Schema: accounts; Owner: postgres
--
-- WISHLIST_ITEMS: Products a user wants to save for later
-- "Wishlist" or "Save for Later" feature - stores products user is interested in
-- but doesn't want to add to cart yet (maybe waiting for sale, comparing options, etc.)
--
-- FIELDS:
-- - user_id: The user who saved this product (foreign key to accounts.users)
-- - product_id: The saved product (foreign key to store.products)
-- - created_at: When the product was added to wishlist
--
-- USAGE:
-- - Add to wishlist: php/wishlist/index.php (POST)
-- - View wishlist: php/wishlist/index.php (GET)
-- - Remove from wishlist: php/wishlist/index.php (DELETE)
-- - Frontend: store/wishlist.html displays saved products

CREATE TABLE accounts.wishlist_items (
    user_id integer NOT NULL,
    product_id integer NOT NULL,
    created_at timestamp with time zone DEFAULT now()
);


ALTER TABLE accounts.wishlist_items OWNER TO postgres;

-- ============================================================================
-- PUBLIC SCHEMA TABLES
-- ============================================================================
-- General-purpose tables not tied to specific business domains

--
-- TOC entry 222 (class 1259 OID 16388)
-- Name: contact_messages; Type: TABLE; Schema: public; Owner: postgres
--
-- CONTACT_MESSAGES: Customer inquiries and support requests
-- Stores messages sent via the contact form (pages/contact.html)
-- Admin can view and respond to messages
--
-- FIELDS:
-- - id: Primary key
-- - name: Customer's name
-- - email: Customer's email for reply
-- - subject: Message subject/topic
-- - message: The customer's message text
-- - created_at: When message was submitted
-- - status: Processing status (new | read | responded | closed)

CREATE TABLE public.contact_messages (
    id integer NOT NULL,
    name character varying(150) NOT NULL,
    email character varying(255) NOT NULL,
    subject character varying(255),
    message text NOT NULL,
    created_at timestamp with time zone DEFAULT now(),
    status character varying(50) DEFAULT 'new'::character varying
);


ALTER TABLE public.contact_messages OWNER TO postgres;

--
-- TOC entry 223 (class 1259 OID 16399)
-- Name: contact_messages_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.contact_messages_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.contact_messages_id_seq OWNER TO postgres;

--
-- TOC entry 5080 (class 0 OID 0)
-- Dependencies: 223
-- Name: contact_messages_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.contact_messages_id_seq OWNED BY public.contact_messages.id;


--
-- TOC entry 224 (class 1259 OID 16400)
-- Name: job_applications; Type: TABLE; Schema: public; Owner: postgres
--
-- JOB_APPLICATIONS: Career applications for open positions
-- Stores applications submitted via careers page (pages/careers.html)
-- Admin reviews applications via admin/admin_careers.html
--
-- FIELDS:
-- - id: Primary key
-- - full_name: Applicant's full name
-- - email: Applicant's contact email
-- - phone: Applicant's phone number (optional)
-- - position: Position applied for (e.g., "Technician", "Sales Associate")
-- - cv_url: Path to uploaded CV file (stored in uploads/cvs/ directory)
-- - message: Applicant's cover letter or additional message
-- - created_at: Application submission date
-- - status: Application workflow stage
--
-- STATUS WORKFLOW:
-- 1. new: Just submitted, not yet reviewed
-- 2. reviewed: Admin has viewed the application
-- 3. interviewed: Applicant was interviewed
-- 4. hired: Applicant was hired (successful)
-- 5. rejected: Application declined
--
-- CV UPLOAD HANDLING:
-- - File upload: php/careers/apply.php processes multipart form data
-- - Allowed formats: PDF, DOC, DOCX (max 5MB)
-- - Stored in: uploads/cvs/{filename}
-- - Security: Validates file type and size before accepting

CREATE TABLE public.job_applications (
    id integer NOT NULL,
    full_name character varying(255) NOT NULL,
    email character varying(255) NOT NULL,
    phone character varying(50),
    "position" character varying(255) NOT NULL,
    cv_url text,
    message text,
    created_at timestamp with time zone DEFAULT now(),
    status character varying(50) DEFAULT 'new'::character varying
);


ALTER TABLE public.job_applications OWNER TO postgres;

--
-- TOC entry 225 (class 1259 OID 16411)
-- Name: job_applications_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.job_applications_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.job_applications_id_seq OWNER TO postgres;

--
-- TOC entry 5081 (class 0 OID 0)
-- Dependencies: 225
-- Name: job_applications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.job_applications_id_seq OWNED BY public.job_applications.id;

-- ============================================================================
-- SERVICE SCHEMA TABLES
-- ============================================================================
-- Tables for PC build configurations and technical support services

--
-- TOC entry 235 (class 1259 OID 16470)
-- Name: appointments; Type: TABLE; Schema: service; Owner: postgres
--
-- APPOINTMENTS: Scheduled service appointments with technicians
-- Links service tickets to specific technicians and appointment times
-- Used for PC building, repairs, upgrades, and technical consultations
--
-- FIELDS:
-- - id: Primary key
-- - ticket_id: The service request this appointment fulfills (foreign key to service.tickets)
-- - technician_id: The assigned technician (foreign key to accounts.users where role='technician')
-- - scheduled_at: Date and time of the appointment
-- - notes: Additional information (customer address, special requirements, etc.)
--
-- WORKFLOW:
-- 1. Customer books service (assembly/book-assembly.html)
-- 2. php/assembly/book.php creates ticket and appointment
-- 3. Technician views appointments (assembly/technician-assembly.html)
-- 4. Admin can assign/reassign technicians (php/admin/appointments.php)
--
-- RELATIONSHIP:
-- One ticket → One appointment (1:1 relationship)

CREATE TABLE service.appointments (
    id integer NOT NULL,
    ticket_id integer,
    technician_id integer,
    scheduled_at timestamp with time zone NOT NULL,
    notes text
);


ALTER TABLE service.appointments OWNER TO postgres;

--
-- TOC entry 236 (class 1259 OID 16477)
-- Name: appointments_id_seq; Type: SEQUENCE; Schema: service; Owner: postgres
--

CREATE SEQUENCE service.appointments_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE service.appointments_id_seq OWNER TO postgres;

--
-- TOC entry 5082 (class 0 OID 0)
-- Dependencies: 236
-- Name: appointments_id_seq; Type: SEQUENCE OWNED BY; Schema: service; Owner: postgres
--

ALTER SEQUENCE service.appointments_id_seq OWNED BY service.appointments.id;


--
-- TOC entry 237 (class 1259 OID 16478)
-- Name: pc_build_items; Type: TABLE; Schema: service; Owner: postgres
--
-- PC_BUILD_ITEMS: Components in a saved PC configuration
-- Junction table linking PC builds to products (many-to-many relationship)
-- Each row represents one component in a build (CPU, GPU, RAM, etc.)
--
-- FIELDS:
-- - build_id: The PC configuration this component belongs to (foreign key to service.pc_builds)
-- - product_id: The component/product (foreign key to store.products)
-- - quantity: How many units of this component (usually 1, except for RAM sticks, fans, etc.)
--
-- EXAMPLE BUILD:
-- Build Name: "Gaming Beast"
-- Items:
--   - Intel Core i9-14900K (quantity=1)
--   - RTX 4090 (quantity=1)
--   - Corsair RAM 32GB (quantity=2) -- Two 32GB sticks
--   - Samsung 980 Pro 1TB (quantity=1)

CREATE TABLE service.pc_build_items (
    build_id integer NOT NULL,
    product_id integer NOT NULL,
    quantity integer DEFAULT 1,
    CONSTRAINT pc_build_items_quantity_check CHECK ((quantity > 0))
);


ALTER TABLE service.pc_build_items OWNER TO postgres;

--
-- TOC entry 238 (class 1259 OID 16485)
-- Name: pc_builds; Type: TABLE; Schema: service; Owner: postgres
--
-- PC_BUILDS: Saved PC configurations created by users
-- Users can build custom PCs using either:
-- 1. AI-powered builder (builder/pcbuilder-ai.html) - recommends compatible components
-- 2. Manual builder (builder/pcbuilder.html) - user selects each component
--
-- FIELDS:
-- - id: Primary key
-- - user_id: The user who created this build (foreign key to accounts.users)
-- - name: User-given name for the build (e.g., "Gaming PC", "Workstation 2024")
-- - created_at: When the build was saved
--
-- PURPOSE:
-- - Save incomplete builds to finish later
-- - Compare multiple build configurations
-- - Share builds with friends/technicians
-- - Reuse builds as templates
--
-- USAGE:
-- - Save build: php/builds/index.php (POST)
-- - View builds: php/builds/index.php (GET)
-- - Delete build: php/builds/index.php (DELETE)
-- - Frontend: builder/saved-builds.html displays user's builds

CREATE TABLE service.pc_builds (
    id integer NOT NULL,
    user_id integer,
    name character varying(255) NOT NULL,
    created_at timestamp with time zone DEFAULT now()
);


ALTER TABLE service.pc_builds OWNER TO postgres;

--
-- TOC entry 239 (class 1259 OID 16491)
-- Name: pc_builds_id_seq; Type: SEQUENCE; Schema: service; Owner: postgres
--

CREATE SEQUENCE service.pc_builds_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE service.pc_builds_id_seq OWNER TO postgres;

--
-- TOC entry 5083 (class 0 OID 0)
-- Dependencies: 239
-- Name: pc_builds_id_seq; Type: SEQUENCE OWNED BY; Schema: service; Owner: postgres
--

ALTER SEQUENCE service.pc_builds_id_seq OWNED BY service.pc_builds.id;


--
-- TOC entry 240 (class 1259 OID 16492)
-- Name: tickets; Type: TABLE; Schema: service; Owner: postgres
--
-- TICKETS: Service requests from customers
-- Represents a customer's request for technical services
-- Each ticket leads to one appointment with a technician
--
-- FIELDS:
-- - id: Primary key
-- - user_id: The customer requesting service (foreign key to accounts.users)
-- - type: Service category (repair | upgrade | build | consultation)
-- - description: Customer's description of what they need
-- - status: Ticket workflow stage
-- - created_at: When ticket was created
--
-- SERVICE TYPES:
-- - repair: Fix broken/malfunctioning PC or component
-- - upgrade: Install new components (more RAM, better GPU, etc.)
-- - build: Full PC assembly from components
-- - consultation: Technical advice, recommendations
--
-- STATUS WORKFLOW:
-- 1. new: Just created, awaiting assignment
-- 2. assigned: Technician assigned, awaiting appointment
-- 3. in_progress: Technician working on the request
-- 4. completed: Service completed successfully
-- 5. cancelled: Customer cancelled the request
--
-- USAGE:
-- Customer books service → ticket created → appointment scheduled → ticket updated

CREATE TABLE service.tickets (
    id integer NOT NULL,
    user_id integer,
    type character varying(50) NOT NULL,
    description text,
    status character varying(50) DEFAULT 'new'::character varying,
    created_at timestamp with time zone DEFAULT now()
);


ALTER TABLE service.tickets OWNER TO postgres;

--
-- TOC entry 241 (class 1259 OID 16501)
-- Name: tickets_id_seq; Type: SEQUENCE; Schema: service; Owner: postgres
--

CREATE SEQUENCE service.tickets_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE service.tickets_id_seq OWNER TO postgres;

--
-- TOC entry 5084 (class 0 OID 0)
-- Dependencies: 241
-- Name: tickets_id_seq; Type: SEQUENCE OWNED BY; Schema: service; Owner: postgres
--

ALTER SEQUENCE service.tickets_id_seq OWNED BY service.tickets.id;

-- ============================================================================
-- STORE SCHEMA TABLES
-- ============================================================================
-- Product catalog with detailed specifications, features, and reviews

--
-- TOC entry 242 (class 1259 OID 16502)
-- Name: product_features; Type: TABLE; Schema: store; Owner: postgres
--
-- PRODUCT_FEATURES: Highlighted features/selling points of a product
-- Marketing-focused text displayed prominently on product pages
-- Examples: "RGB Lighting", "5 Year Warranty", "Ultra Quiet Operation"
--
-- FIELDS:
-- - id: Primary key
-- - product_id: The product these features belong to (foreign key to store.products)
-- - feature_text: The feature description (max 500 characters)
-- - feature_order: Display order (lower numbers first, for UI organization)
--
-- USAGE:
-- Displayed in product detail page (store/product.html) as bullet points
-- Helps customers quickly understand key benefits

CREATE TABLE store.product_features (
    id integer NOT NULL,
    product_id integer NOT NULL,
    feature_text character varying(500) NOT NULL,
    feature_order integer DEFAULT 0 NOT NULL
);


ALTER TABLE store.product_features OWNER TO postgres;

--
-- TOC entry 243 (class 1259 OID 16512)
-- Name: product_reviews; Type: TABLE; Schema: store; Owner: postgres
--
-- PRODUCT_REVIEWS: Customer reviews and ratings for products
-- Helps build trust and provides social proof for purchasing decisions
--
-- FIELDS:
-- - id: Primary key
-- - product_id: The reviewed product (foreign key to store.products)
-- - rating: Star rating (1.0 to 5.0, e.g., 4.5 stars)
-- - review_date: When the review was written
-- - review_text: Customer's written review (optional, can just rate without text)
-- - verified: TRUE if customer actually purchased this product (verified purchase badge)
-- - created_at: Database timestamp (different from review_date for tracking)
-- - user_id: The reviewer (foreign key to accounts.users, optional for anonymous reviews)
--
-- RATING SYSTEM:
-- - 1.0 = Poor
-- - 2.0 = Fair
-- - 3.0 = Good
-- - 4.0 = Very Good
-- - 5.0 = Excellent
--
-- VERIFIED PURCHASES:
-- If user bought the product, their review gets a "Verified Purchase" badge
-- Increases review credibility

CREATE TABLE store.product_reviews (
    id integer NOT NULL,
    product_id integer NOT NULL,
    rating numeric(2,1) NOT NULL,
    review_date date NOT NULL,
    review_text text,
    verified boolean DEFAULT false NOT NULL,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    user_id integer
);


ALTER TABLE store.product_reviews OWNER TO postgres;

--
-- TOC entry 244 (class 1259 OID 16525)
-- Name: product_specs; Type: TABLE; Schema: store; Owner: postgres
--
-- PRODUCT_SPECS: Short specification bullets for product listings
-- Quick overview specs shown on product cards in the store
-- Examples: "16GB RAM", "1TB SSD", "WiFi 6E"
--
-- FIELDS:
-- - id: Primary key
-- - product_id: The product these specs belong to (foreign key to store.products)
-- - spec_text: The specification (max 255 characters, keep it short!)
-- - spec_order: Display order (for consistent presentation)
--
-- DIFFERENCE FROM technical_specs:
-- - product_specs: Short bullets for quick scanning ("Intel i9")
-- - technical_specs: Detailed key-value pairs ("CPU Model: Intel Core i9-14900K")

CREATE TABLE store.product_specs (
    id integer NOT NULL,
    product_id integer NOT NULL,
    spec_text character varying(255) NOT NULL,
    spec_order integer DEFAULT 0 NOT NULL
);


ALTER TABLE store.product_specs OWNER TO postgres;

--
-- TOC entry 245 (class 1259 OID 16533)
-- Name: products; Type: TABLE; Schema: store; Owner: postgres
--
-- PRODUCTS: Main product catalog
-- Central table for all products sold in the store (PC components, peripherals, etc.)
-- Referenced by cart_items, order_items, pc_build_items, and wishlist_items
--
-- FIELDS:
-- - id: Primary key
-- - name: Product name (e.g., "NVIDIA GeForce RTX 4090 24GB")
-- - category: Product type (gpu | cpu | ram | motherboard | storage | psu | case | monitor | keyboard | mouse | etc.)
-- - price: Current selling price
-- - old_price: Original price before discount (NULL if no discount, shows as strikethrough on UI)
-- - image: URL/path to product image (for display in store)
-- - badge: Special label (NEW | HOT | SALE | LIMITED | etc.) - shows on product card
-- - rating: Average customer rating (1.0-5.0 stars, calculated from product_reviews)
-- - review_count: Number of reviews (for displaying "123 reviews")
-- - description: Short marketing description for product cards
-- - full_description: Detailed description for product detail page
-- - stock: Available quantity (0 = out of stock, prevents ordering)
-- - warranty: Warranty information (e.g., "3 Years Manufacturer Warranty")
-- - created_at: When product was added to catalog
-- - updated_at: Last modification time (for tracking changes)
--
-- CATEGORIES USED:
-- - cpu: Processors (Intel, AMD)
-- - gpu: Graphics cards
-- - ram: Memory modules
-- - motherboard: Motherboards
-- - storage: SSDs, HDDs
-- - psu: Power supplies
-- - case: PC cases/chassis
-- - cooling: CPU coolers, case fans
-- - monitor: Displays
-- - keyboard: Keyboards
-- - mouse: Mice
-- - headset: Audio devices
--
-- PRICE DISPLAY:
-- If old_price exists and > price: Show discount percentage
-- Example: price=$799, old_price=$999 → Display "20% OFF"
--
-- STOCK MANAGEMENT:
-- When order placed, stock should be decremented (not yet implemented)
-- If stock=0, product shows "Out of Stock" and cannot be ordered

CREATE TABLE store.products (
    id integer NOT NULL,
    name character varying(255) NOT NULL,
    category character varying(50) NOT NULL,
    price numeric(10,2) NOT NULL,
    old_price numeric(10,2),
    image character varying(500),
    badge character varying(50),
    rating numeric(2,1),
    review_count integer DEFAULT 0 NOT NULL,
    description text,
    full_description text,
    stock integer DEFAULT 0 NOT NULL,
    warranty character varying(255),
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL
);


ALTER TABLE store.products OWNER TO postgres;

--
-- TOC entry 246 (class 1259 OID 16550)
-- Name: technical_specs; Type: TABLE; Schema: store; Owner: postgres
--
-- TECHNICAL_SPECS: Detailed technical specifications as key-value pairs
-- Used for comprehensive product information on detail pages
-- Stored as key-value pairs for flexibility and searchability
--
-- FIELDS:
-- - id: Primary key
-- - product_id: The product these specs belong to (foreign key to store.products)
-- - spec_key: Specification name/label (e.g., "Core Count", "Base Clock", "Memory Type")
-- - spec_value: Specification value (e.g., "24 Cores", "2.4 GHz", "DDR5-6000")
--
-- EXAMPLES FOR RTX 4090:
-- - spec_key="GPU Architecture", spec_value="Ada Lovelace"
-- - spec_key="CUDA Cores", spec_value="16384"
-- - spec_key="Memory", spec_value="24GB GDDR6X"
-- - spec_key="TDP", spec_value="450W"
-- - spec_key="Recommended PSU", spec_value="850W"
--
-- WHY KEY-VALUE STORAGE?
-- - Different products have different specs (CPU has cores, GPU has CUDA cores, etc.)
-- - Flexible schema - no need to alter table when adding new spec types
-- - Easy to search/filter (e.g., "Find all GPUs with Memory >= 16GB")
--
-- DISPLAY:
-- Product detail page shows as a table:
-- | GPU Architecture | Ada Lovelace |
-- | CUDA Cores       | 16384        |
-- | Memory           | 24GB GDDR6X  |

CREATE TABLE store.technical_specs (
    id integer NOT NULL,
    product_id integer NOT NULL,
    spec_key character varying(100) NOT NULL,
    spec_value character varying(500) NOT NULL
);


ALTER TABLE store.technical_specs OWNER TO postgres;

--
-- TOC entry 4835 (class 2604 OID 16559)
-- Name: carts id; Type: DEFAULT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.carts ALTER COLUMN id SET DEFAULT nextval('accounts.carts_id_seq'::regclass);


--
-- TOC entry 4837 (class 2604 OID 16560)
-- Name: orders id; Type: DEFAULT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.orders ALTER COLUMN id SET DEFAULT nextval('accounts.orders_id_seq'::regclass);


--
-- TOC entry 4840 (class 2604 OID 16561)
-- Name: users id; Type: DEFAULT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.users ALTER COLUMN id SET DEFAULT nextval('accounts.users_id_seq'::regclass);


--
-- TOC entry 4829 (class 2604 OID 16562)
-- Name: contact_messages id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.contact_messages ALTER COLUMN id SET DEFAULT nextval('public.contact_messages_id_seq'::regclass);


--
-- TOC entry 4832 (class 2604 OID 16563)
-- Name: job_applications id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.job_applications ALTER COLUMN id SET DEFAULT nextval('public.job_applications_id_seq'::regclass);


--
-- TOC entry 4844 (class 2604 OID 16564)
-- Name: appointments id; Type: DEFAULT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.appointments ALTER COLUMN id SET DEFAULT nextval('service.appointments_id_seq'::regclass);


--
-- TOC entry 4846 (class 2604 OID 16565)
-- Name: pc_builds id; Type: DEFAULT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.pc_builds ALTER COLUMN id SET DEFAULT nextval('service.pc_builds_id_seq'::regclass);


--
-- TOC entry 4848 (class 2604 OID 16566)
-- Name: tickets id; Type: DEFAULT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.tickets ALTER COLUMN id SET DEFAULT nextval('service.tickets_id_seq'::regclass);


--
-- TOC entry 4868 (class 2606 OID 16568)
-- Name: cart_items cart_items_pkey; Type: CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.cart_items
    ADD CONSTRAINT cart_items_pkey PRIMARY KEY (cart_id, product_id);


--
-- TOC entry 4870 (class 2606 OID 16570)
-- Name: carts carts_pkey; Type: CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.carts
    ADD CONSTRAINT carts_pkey PRIMARY KEY (id);


--
-- TOC entry 4872 (class 2606 OID 16572)
-- Name: carts carts_user_id_key; Type: CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.carts
    ADD CONSTRAINT carts_user_id_key UNIQUE (user_id);


--
-- TOC entry 4874 (class 2606 OID 16574)
-- Name: order_items order_items_pkey; Type: CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.order_items
    ADD CONSTRAINT order_items_pkey PRIMARY KEY (order_id, product_id);


--
-- TOC entry 4876 (class 2606 OID 16576)
-- Name: orders orders_pkey; Type: CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.orders
    ADD CONSTRAINT orders_pkey PRIMARY KEY (id);


--
-- TOC entry 4878 (class 2606 OID 16578)
-- Name: users users_email_key; Type: CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.users
    ADD CONSTRAINT users_email_key UNIQUE (email);


--
-- TOC entry 4880 (class 2606 OID 16580)
-- Name: users users_pkey; Type: CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- TOC entry 4882 (class 2606 OID 16582)
-- Name: wishlist_items wishlist_items_pkey; Type: CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.wishlist_items
    ADD CONSTRAINT wishlist_items_pkey PRIMARY KEY (user_id, product_id);


--
-- TOC entry 4864 (class 2606 OID 16415)
-- Name: contact_messages contact_messages_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.contact_messages
    ADD CONSTRAINT contact_messages_pkey PRIMARY KEY (id);


--
-- TOC entry 4866 (class 2606 OID 16417)
-- Name: job_applications job_applications_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.job_applications
    ADD CONSTRAINT job_applications_pkey PRIMARY KEY (id);


--
-- TOC entry 4884 (class 2606 OID 16584)
-- Name: appointments appointments_pkey; Type: CONSTRAINT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.appointments
    ADD CONSTRAINT appointments_pkey PRIMARY KEY (id);


--
-- TOC entry 4886 (class 2606 OID 16586)
-- Name: pc_build_items pc_build_items_pkey; Type: CONSTRAINT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.pc_build_items
    ADD CONSTRAINT pc_build_items_pkey PRIMARY KEY (build_id, product_id);


--
-- TOC entry 4888 (class 2606 OID 16588)
-- Name: pc_builds pc_builds_pkey; Type: CONSTRAINT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.pc_builds
    ADD CONSTRAINT pc_builds_pkey PRIMARY KEY (id);


--
-- TOC entry 4890 (class 2606 OID 16590)
-- Name: tickets tickets_pkey; Type: CONSTRAINT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.tickets
    ADD CONSTRAINT tickets_pkey PRIMARY KEY (id);


--
-- TOC entry 4893 (class 2606 OID 16592)
-- Name: product_features product_features_pkey; Type: CONSTRAINT; Schema: store; Owner: postgres
--

ALTER TABLE ONLY store.product_features
    ADD CONSTRAINT product_features_pkey PRIMARY KEY (id);


--
-- TOC entry 4896 (class 2606 OID 16594)
-- Name: product_reviews product_reviews_pkey; Type: CONSTRAINT; Schema: store; Owner: postgres
--

ALTER TABLE ONLY store.product_reviews
    ADD CONSTRAINT product_reviews_pkey PRIMARY KEY (id);


--
-- TOC entry 4899 (class 2606 OID 16596)
-- Name: product_specs product_specs_pkey; Type: CONSTRAINT; Schema: store; Owner: postgres
--

ALTER TABLE ONLY store.product_specs
    ADD CONSTRAINT product_specs_pkey PRIMARY KEY (id);


--
-- TOC entry 4902 (class 2606 OID 16598)
-- Name: products products_pkey; Type: CONSTRAINT; Schema: store; Owner: postgres
--

ALTER TABLE ONLY store.products
    ADD CONSTRAINT products_pkey PRIMARY KEY (id);


--
-- TOC entry 4905 (class 2606 OID 16600)
-- Name: technical_specs technical_specs_pkey; Type: CONSTRAINT; Schema: store; Owner: postgres
--

ALTER TABLE ONLY store.technical_specs
    ADD CONSTRAINT technical_specs_pkey PRIMARY KEY (id);


--
-- TOC entry 4891 (class 1259 OID 16601)
-- Name: idx_product_features_product_id; Type: INDEX; Schema: store; Owner: postgres
--

CREATE INDEX idx_product_features_product_id ON store.product_features USING btree (product_id);


--
-- TOC entry 4894 (class 1259 OID 16602)
-- Name: idx_product_reviews_product_id; Type: INDEX; Schema: store; Owner: postgres
--

CREATE INDEX idx_product_reviews_product_id ON store.product_reviews USING btree (product_id);


--
-- TOC entry 4897 (class 1259 OID 16603)
-- Name: idx_product_specs_product_id; Type: INDEX; Schema: store; Owner: postgres
--

CREATE INDEX idx_product_specs_product_id ON store.product_specs USING btree (product_id);


--
-- TOC entry 4900 (class 1259 OID 16604)
-- Name: idx_products_category; Type: INDEX; Schema: store; Owner: postgres
--

CREATE INDEX idx_products_category ON store.products USING btree (category);


--
-- TOC entry 4903 (class 1259 OID 16605)
-- Name: idx_technical_specs_product_id; Type: INDEX; Schema: store; Owner: postgres
--

CREATE INDEX idx_technical_specs_product_id ON store.technical_specs USING btree (product_id);


--
-- TOC entry 4906 (class 2606 OID 16606)
-- Name: cart_items cart_items_cart_id_fkey; Type: FK CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.cart_items
    ADD CONSTRAINT cart_items_cart_id_fkey FOREIGN KEY (cart_id) REFERENCES accounts.carts(id) ON DELETE CASCADE;


--
-- TOC entry 4907 (class 2606 OID 16611)
-- Name: cart_items cart_items_product_id_fkey; Type: FK CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.cart_items
    ADD CONSTRAINT cart_items_product_id_fkey FOREIGN KEY (product_id) REFERENCES store.products(id) ON DELETE CASCADE;


--
-- TOC entry 4908 (class 2606 OID 16616)
-- Name: carts carts_user_id_fkey; Type: FK CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.carts
    ADD CONSTRAINT carts_user_id_fkey FOREIGN KEY (user_id) REFERENCES accounts.users(id) ON DELETE CASCADE;


--
-- TOC entry 4909 (class 2606 OID 16621)
-- Name: order_items order_items_order_id_fkey; Type: FK CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.order_items
    ADD CONSTRAINT order_items_order_id_fkey FOREIGN KEY (order_id) REFERENCES accounts.orders(id) ON DELETE CASCADE;


--
-- TOC entry 4910 (class 2606 OID 16626)
-- Name: order_items order_items_product_id_fkey; Type: FK CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.order_items
    ADD CONSTRAINT order_items_product_id_fkey FOREIGN KEY (product_id) REFERENCES store.products(id) ON DELETE SET NULL;


--
-- TOC entry 4911 (class 2606 OID 16631)
-- Name: orders orders_user_id_fkey; Type: FK CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.orders
    ADD CONSTRAINT orders_user_id_fkey FOREIGN KEY (user_id) REFERENCES accounts.users(id) ON DELETE SET NULL;


--
-- TOC entry 4912 (class 2606 OID 16636)
-- Name: wishlist_items wishlist_items_product_id_fkey; Type: FK CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.wishlist_items
    ADD CONSTRAINT wishlist_items_product_id_fkey FOREIGN KEY (product_id) REFERENCES store.products(id) ON DELETE CASCADE;


--
-- TOC entry 4913 (class 2606 OID 16641)
-- Name: wishlist_items wishlist_items_user_id_fkey; Type: FK CONSTRAINT; Schema: accounts; Owner: postgres
--

ALTER TABLE ONLY accounts.wishlist_items
    ADD CONSTRAINT wishlist_items_user_id_fkey FOREIGN KEY (user_id) REFERENCES accounts.users(id) ON DELETE CASCADE;


--
-- TOC entry 4914 (class 2606 OID 16646)
-- Name: appointments appointments_technician_id_fkey; Type: FK CONSTRAINT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.appointments
    ADD CONSTRAINT appointments_technician_id_fkey FOREIGN KEY (technician_id) REFERENCES accounts.users(id) ON DELETE SET NULL;


--
-- TOC entry 4915 (class 2606 OID 16651)
-- Name: appointments appointments_ticket_id_fkey; Type: FK CONSTRAINT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.appointments
    ADD CONSTRAINT appointments_ticket_id_fkey FOREIGN KEY (ticket_id) REFERENCES service.tickets(id) ON DELETE CASCADE;


--
-- TOC entry 4916 (class 2606 OID 16656)
-- Name: pc_build_items pc_build_items_build_id_fkey; Type: FK CONSTRAINT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.pc_build_items
    ADD CONSTRAINT pc_build_items_build_id_fkey FOREIGN KEY (build_id) REFERENCES service.pc_builds(id) ON DELETE CASCADE;


--
-- TOC entry 4917 (class 2606 OID 16661)
-- Name: pc_build_items pc_build_items_product_id_fkey; Type: FK CONSTRAINT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.pc_build_items
    ADD CONSTRAINT pc_build_items_product_id_fkey FOREIGN KEY (product_id) REFERENCES store.products(id) ON DELETE CASCADE;


--
-- TOC entry 4918 (class 2606 OID 16666)
-- Name: pc_builds pc_builds_user_id_fkey; Type: FK CONSTRAINT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.pc_builds
    ADD CONSTRAINT pc_builds_user_id_fkey FOREIGN KEY (user_id) REFERENCES accounts.users(id) ON DELETE CASCADE;


--
-- TOC entry 4919 (class 2606 OID 16671)
-- Name: tickets tickets_user_id_fkey; Type: FK CONSTRAINT; Schema: service; Owner: postgres
--

ALTER TABLE ONLY service.tickets
    ADD CONSTRAINT tickets_user_id_fkey FOREIGN KEY (user_id) REFERENCES accounts.users(id) ON DELETE CASCADE;


--
-- TOC entry 4920 (class 2606 OID 16676)
-- Name: product_features fk_features_product; Type: FK CONSTRAINT; Schema: store; Owner: postgres
--

ALTER TABLE ONLY store.product_features
    ADD CONSTRAINT fk_features_product FOREIGN KEY (product_id) REFERENCES store.products(id) ON DELETE CASCADE;


--
-- TOC entry 4921 (class 2606 OID 16681)
-- Name: product_reviews fk_reviews_product; Type: FK CONSTRAINT; Schema: store; Owner: postgres
--

ALTER TABLE ONLY store.product_reviews
    ADD CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES store.products(id) ON DELETE CASCADE;


--
-- TOC entry 4923 (class 2606 OID 16686)
-- Name: product_specs fk_specs_product; Type: FK CONSTRAINT; Schema: store; Owner: postgres
--

ALTER TABLE ONLY store.product_specs
    ADD CONSTRAINT fk_specs_product FOREIGN KEY (product_id) REFERENCES store.products(id) ON DELETE CASCADE;


--
-- TOC entry 4924 (class 2606 OID 16691)
-- Name: technical_specs fk_tech_specs_product; Type: FK CONSTRAINT; Schema: store; Owner: postgres
--

ALTER TABLE ONLY store.technical_specs
    ADD CONSTRAINT fk_tech_specs_product FOREIGN KEY (product_id) REFERENCES store.products(id) ON DELETE CASCADE;


--
-- TOC entry 4922 (class 2606 OID 16696)
-- Name: product_reviews product_reviews_user_id_fkey; Type: FK CONSTRAINT; Schema: store; Owner: postgres
--

ALTER TABLE ONLY store.product_reviews
    ADD CONSTRAINT product_reviews_user_id_fkey FOREIGN KEY (user_id) REFERENCES accounts.users(id) ON DELETE CASCADE;


-- Completed on 2026-02-22 19:58:52

--
-- PostgreSQL database dump complete
--

\unrestrict XhhgY5yLmPwqNdtEnrekPCE4J780nrOqIHo8naqTyScl12gwtHWVdJAhiUBuifN

