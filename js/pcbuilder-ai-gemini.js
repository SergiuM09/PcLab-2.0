// Gemini AI PC Builder Integration
// This script handles the AI-powered PC build recommendations

// Import Gemini AI SDK (loaded via CDN in HTML)
const GEMINI_API_URL = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent';

let conversationHistory = [];
let currentBuildConfig = null;

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('🤖 Initializing Gemini AI PC Builder...');
    initializeChatInterface();
    updateSavedBuildsCount();
});

// Initialize chat interface
function initializeChatInterface() {
    const chatContainer = document.getElementById('chatContainer');
    const inputArea = document.getElementById('inputArea');
    
    if (!chatContainer || !inputArea) {
        console.error('Chat elements not found');
        return;
    }
    
    // Add welcome message
    addAIMessage('Bun! Sunt asistentul tu AI pentru construirea PC-ului perfect. Hai s începem! 🚀');
    
    // Start with first question
    setTimeout(() => {
        askFirstQuestion();
    }, 500);
}

// Ask first question
function askFirstQuestion() {
    addAIMessage('Pentru ce vei folosi PC-ul? (ex: gaming, video editing, programare, office work, streaming)');
    showTextInput('Descrie utilizarea principal...');
}

// Show text input
function showTextInput(placeholder) {
    const inputArea = document.getElementById('inputArea');
    inputArea.innerHTML = \
        <div class="input-group">
            <input type="text" id="userTextInput" placeholder="\" class="text-input">
            <button onclick="submitResponse()" class="submit-btn">
                <span id="submitText">Trimite</span>
                <span id="loadingSpinner" class="loading-spinner" style="display:none;">⏳</span>
            </button>
        </div>
    \;
    
    // Add Enter key listener
    document.getElementById('userTextInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            submitResponse();
        }
    });
    
    // Focus input
    document.getElementById('userTextInput').focus();
}

// Submit user response
async function submitResponse() {
    const input = document.getElementById('userTextInput');
    const userMessage = input.value.trim();
    
    if (!userMessage) return;
    
    // Add user message to chat
    addUserMessage(userMessage);
    
    // Clear input
    input.value = '';
    
    // Show loading
    showLoading(true);
    
    // Get AI response
    await getAIResponse(userMessage);
    
    // Hide loading
    showLoading(false);
}

// Add user message to chat
function addUserMessage(message) {
    const chatContainer = document.getElementById('chatContainer');
    const messageDiv = document.createElement('div');
    messageDiv.className = 'message user-message';
    messageDiv.innerHTML = \
        <div class="message-avatar">👤</div>
        <div class="message-content">\</div>
    \;
    chatContainer.appendChild(messageDiv);
    chatContainer.scrollTop = chatContainer.scrollHeight;
    
    // Save to history
    conversationHistory.push({
        role: 'user',
        message: message
    });
}

// Add AI message to chat
function addAIMessage(message) {
    const chatContainer = document.getElementById('chatContainer');
    const messageDiv = document.createElement('div');
    messageDiv.className = 'message ai-message';
    messageDiv.innerHTML = \
        <div class="message-avatar">��</div>
        <div class="message-content">\</div>
    \;
    chatContainer.appendChild(messageDiv);
    chatContainer.scrollTop = chatContainer.scrollHeight;
    
    // Save to history
    conversationHistory.push({
        role: 'ai',
        message: message
    });
}

// Get AI response from Gemini
async function getAIResponse(userMessage) {
    try {
        // Check if API key is configured
        if (!window.AI_CONFIG || window.AI_CONFIG.apiKey === 'YOUR_API_KEY_HERE') {
            addAIMessage('⚠️ Eroare: API Key-ul Gemini nu este configurat. Te rog acceseaz ai-config.js i adaug API Key-ul tu de la https://aistudio.google.com/');
            return;
        }
        
        // Create prompt for PC build recommendation
        const prompt = createBuildPrompt(userMessage);
        
        // Call Gemini API
        const response = await fetch(\\?key=\\, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                contents: [{
                    parts: [{
                        text: prompt
                    }]
                }],
                generationConfig: {
                    temperature: 0.7,
                    maxOutputTokens: 2048,
                }
            })
        });
        
        if (!response.ok) {
            const errorData = await response.json();
            console.error('Gemini API Error:', errorData);
            addAIMessage(\❌ Eroare API: \\);
            return;
        }
        
        const data = await response.json();
        const aiResponse = data.candidates[0].content.parts[0].text;
        
        // Try to parse JSON response for build configuration
        try {
            const buildData = extractJSONFromResponse(aiResponse);
            if (buildData && buildData.components) {
                currentBuildConfig = buildData;
                displayBuildConfiguration(buildData);
            } else {
                // Just show the text response
                addAIMessage(aiResponse);
            }
        } catch (e) {
            // If not JSON, show as regular message
            addAIMessage(aiResponse);
        }
        
    } catch (error) {
        console.error('Error calling Gemini API:', error);
        addAIMessage('❌ A aprut o eroare la comunicarea cu AI-ul. Verific conexiunea i API Key-ul.');
    }
}

// Create build prompt based on conversation
function createBuildPrompt(userMessage) {
    return \You are an expert PC building assistant. Based on the user's requirements, provide a complete PC build recommendation.

User request: "\"

Please provide a detailed PC build recommendation in JSON format:
{
  "usage": "gaming/editing/programming/etc",
  "budget": "estimated budget in Romanian LEI",
  "explanation": "Brief explanation in Romanian (2-3 sentences)",
  "components": [
    {"type": "Procesor", "name": "AMD Ryzen 5 5600X", "price": 950, "specs": "6 cores, 12 threads, 3.7GHz"},
    {"type": "Plac de baz", "name": "MSI B550-A PRO", "price": 550, "specs": "ATX, AM4, DDR4"},
    {"type": "RAM", "name": "Corsair Vengeance 16GB DDR4 3200MHz", "price": 280, "specs": "16GB (2x8GB), 3200MHz"},
    {"type": "Plac video", "name": "NVIDIA RTX 4060", "price": 1850, "specs": "8GB GDDR6"},
    {"type": "Stocare", "name": "Samsung 970 EVO Plus 500GB", "price": 320, "specs": "NVMe SSD, 500GB"},
    {"type": "Surs", "name": "Seasonic 650W 80+ Gold", "price": 450, "specs": "650W, Modular"},
    {"type": "Carcas", "name": "NZXT H510", "price": 350, "specs": "ATX Mid Tower"}
  ],
  "total": 4750,
  "performance": "Description of expected performance in Romanian"
}

Rules:
- Use realistic Romanian market prices in LEI
- Include real product names available in Romania
- All text in Romanian
- Must include all 7 component types
- Response must be valid JSON\;
}

// Extract JSON from AI response
function extractJSONFromResponse(text) {
    const jsonMatch = text.match(/\{[\s\S]*\}/);
    if (jsonMatch) {
        return JSON.parse(jsonMatch[0]);
    }
    return null;
}

// Display build configuration
function displayBuildConfiguration(buildData) {
    const resultContainer = document.getElementById('resultContainer');
    const configSummary = document.getElementById('configSummary');
    const configDetails = document.getElementById('configDetails');
    
    // Build summary
    configSummary.innerHTML = \
        <div class="summary-item">
            <div class="summary-label">Utilizare:</div>
            <div class="summary-value">\</div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Buget Total:</div>
            <div class="summary-value total-price">\ LEI</div>
        </div>
        <div class="summary-explanation">\</div>
    \;
    
    // Build components list
    let componentsHTML = '<div class="components-list">';
    buildData.components.forEach(component => {
        componentsHTML += \
            <div class="component-card">
                <div class="component-header">
                    <span class="component-type">\</span>
                    <span class="component-price">\ LEI</span>
                </div>
                <div class="component-name">\</div>
                <div class="component-specs">\</div>
            </div>
        \;
    });
    componentsHTML += '</div>';
    
    // Performance info
    if (buildData.performance) {
        componentsHTML += \
            <div class="performance-info">
                <h3>🎯 Performan Estimat</h3>
                <p>\</p>
            </div>
        \;
    }
    
    configDetails.innerHTML = componentsHTML;
    
    // Show result container
    resultContainer.style.display = 'block';
    resultContainer.scrollIntoView({ behavior: 'smooth' });
    
    // Hide input area
    document.getElementById('inputArea').style.display = 'none';
    
    addAIMessage('✅ Am generat configuraia perfect pentru tine! Scroll jos pentru a vedea detaliile complete.');
}

// Save configuration
function saveConfiguration() {
    if (!currentBuildConfig) {
        alert('Nu exist o configuraie de salvat!');
        return;
    }
    
    // Get saved builds from localStorage
    let savedBuilds = JSON.parse(localStorage.getItem('savedPCBuilds') || '[]');
    
    // Add timestamp and ID
    const newBuild = {
        ...currentBuildConfig,
        id: Date.now(),
        savedAt: new Date().toISOString()
    };
    
    savedBuilds.push(newBuild);
    localStorage.setItem('savedPCBuilds', JSON.stringify(savedBuilds));
    
    alert('✅ Configuraia a fost salvat cu succes!');
    updateSavedBuildsCount();
}

// Restart builder
function restartBuilder() {
    // Clear conversation
    conversationHistory = [];
    currentBuildConfig = null;
    
    // Reset UI
    document.getElementById('chatContainer').innerHTML = '';
    document.getElementById('resultContainer').style.display = 'none';
    document.getElementById('inputArea').style.display = 'block';
    
    // Restart
    initializeChatInterface();
}

// Update saved builds count
function updateSavedBuildsCount() {
    const savedBuilds = JSON.parse(localStorage.getItem('savedPCBuilds') || '[]');
    const countElement = document.getElementById('savedCount');
    if (countElement) {
        countElement.textContent = savedBuilds.length;
    }
}

// Show/hide loading state
function showLoading(show) {
    const submitText = document.getElementById('submitText');
    const loadingSpinner = document.getElementById('loadingSpinner');
    const submitBtn = document.querySelector('.submit-btn');
    
    if (show) {
        submitText.style.display = 'none';
        loadingSpinner.style.display = 'inline';
        submitBtn.disabled = true;
    } else {
        submitText.style.display = 'inline';
        loadingSpinner.style.display = 'none';
        submitBtn.disabled = false;
    }
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

console.log('✅ Gemini AI PC Builder script loaded successfully!');