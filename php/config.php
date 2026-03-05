<?php
/**
 * ============================================================================
 * Configuration File - API Keys and External Service Credentials
 * ============================================================================
 * 
 * PURPOSE:
 * This file stores sensitive configuration data including API keys for external
 * services. It's centralized here for easy management and security.
 * 
 * CURRENT SERVICES:
 * - Google Gemini AI: Used for AI-powered PC builder recommendations
 * 
 * SECURITY BEST PRACTICES:
 * For production deployment, this file should be:
 * 1. Moved outside the web-accessible directory (e.g., one level above htdocs)
 * 2. Have restricted file permissions (read-only for web server user)
 * 3. Not committed to version control (add to .gitignore)
 * 4. Use environment variables instead of hardcoded values
 * 
 * Example secure location: c:/xampp/secure/config.php
 * Then update require paths in files that use this (e.g., ai-proxy.php)
 * 
 * HOW TO GET YOUR API KEY:
 * 1. Visit: https://makersuite.google.com/app/apikey
 * 2. Sign in with Google account
 * 3. Create new API key for Gemini AI
 * 4. Replace 'YOUR_GOOGLE_API_KEY_HERE' below with your actual key
 * 
 * USAGE:
 * This file is included in php/ai-proxy.php which proxies requests to Google's
 * Gemini AI API. The proxy pattern keeps the API key secure on the server side
 * instead of exposing it in frontend JavaScript.
 */

// Google Gemini AI API Key
// Used by the AI-powered PC builder (pcbuilder-ai.html) for intelligent
// component recommendations based on user requirements and budget
$GOOGLE_API_KEY = 'YOUR_GOOGLE_API_KEY_HERE';

?>