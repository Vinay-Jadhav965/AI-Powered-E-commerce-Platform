// AI-Powered Recommendation Engine

class RecommendationEngine {
    constructor() {
        this.apiEndpoint = 'api/recommendations.php';
        this.userId = null;
        this.sessionId = this.generateSessionId();
        this.browsingHistory = [];
        this.preferences = {};
    }

    // Generate unique session ID
    generateSessionId() {
        return 'session_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    }

    // Initialize recommendation engine
    init(userId = null) {
        this.userId = userId;
        this.loadUserPreferences();
        this.trackPageView();
    }

    // Load user preferences from localStorage
    loadUserPreferences() {
        const stored = localStorage.getItem('userPreferences');
        if (stored) {
            this.preferences = JSON.parse(stored);
        }
    }

    // Save user preferences to localStorage
    saveUserPreferences() {
        localStorage.setItem('userPreferences', JSON.stringify(this.preferences));
    }

    // Track product view
    trackProductView(productId, productName, category) {
        const viewData = {
            product_id: productId,
            product_name: productName,
            category: category,
            timestamp: Date.now(),
            session_id: this.sessionId
        };

        this.browsingHistory.push(viewData);
        
        // Update category preferences
        if (category) {
            this.preferences.categories = this.preferences.categories || {};
            this.preferences.categories[category] = (this.preferences.categories[category] || 0) + 1;
            this.saveUserPreferences();
        }

        // Send to server for AI processing
        this.sendTrackingData('product_view', viewData);
    }

    // Track page view
    trackPageView() {
        const pageData = {
            page: window.location.pathname,
            timestamp: Date.now(),
            session_id: this.sessionId
        };

        this.sendTrackingData('page_view', pageData);
    }

    // Track cart addition
    trackCartAddition(productId, productName, category) {
        const cartData = {
            product_id: productId,
            product_name: productName,
            category: category,
            timestamp: Date.now(),
            session_id: this.sessionId
        };

        this.sendTrackingData('cart_addition', cartData);
    }

    // Track purchase
    trackPurchase(orderData) {
        const purchaseData = {
            order_id: orderData.orderId,
            products: orderData.products,
            total_amount: orderData.totalAmount,
            timestamp: Date.now(),
            session_id: this.sessionId
        };

        this.sendTrackingData('purchase', purchaseData);
    }

    // Send tracking data to server
    async sendTrackingData(eventType, data) {
        try {
            const response = await fetch('api/tracking.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    event_type: eventType,
                    data: data,
                    user_id: this.userId
                })
            });

            if (!response.ok) {
                console.error('Failed to send tracking data');
            }
        } catch (error) {
            console.error('Error sending tracking data:', error);
        }
    }

    // Get personalized recommendations
    async getRecommendations(type = 'personalized', limit = 6) {
        try {
            const params = new URLSearchParams({
                type: type,
                limit: limit,
                user_id: this.userId || 'anonymous',
                session_id: this.sessionId
            });

            const response = await fetch(`${this.apiEndpoint}?${params}`);
            const data = await response.json();

            if (data.success) {
                return data.recommendations;
            } else {
                console.error('Failed to get recommendations:', data.message);
                return [];
            }
        } catch (error) {
            console.error('Error getting recommendations:', error);
            return [];
        }
    }

    // Get content-based recommendations
    getContentBasedRecommendations(productId, category, limit = 4) {
        // Client-side content-based filtering
        const recommendations = [];
        
        // This would be enhanced with server-side data
        // For now, we'll use a simple category-based approach
        
        return recommendations;
    }

    // Get collaborative filtering recommendations
    getCollaborativeRecommendations(limit = 4) {
        // Client-side collaborative filtering
        const recommendations = [];
        
        // This would be enhanced with server-side data
        // For now, we'll use a simple approach based on popular items
        
        return recommendations;
    }

    // Calculate similarity between two products
    calculateProductSimilarity(product1, product2) {
        let similarity = 0;
        
        // Category similarity
        if (product1.category === product2.category) {
            similarity += 0.4;
        }
        
        // Price range similarity
        const priceDiff = Math.abs(product1.price - product2.price);
        const avgPrice = (product1.price + product2.price) / 2;
        const priceSimilarity = 1 - (priceDiff / avgPrice);
        similarity += priceSimilarity * 0.3;
        
        // Name similarity (simple keyword matching)
        const name1Words = product1.name.toLowerCase().split(' ');
        const name2Words = product2.name.toLowerCase().split(' ');
        const commonWords = name1Words.filter(word => name2Words.includes(word));
        const nameSimilarity = commonWords.length / Math.max(name1Words.length, name2Words.length);
        similarity += nameSimilarity * 0.3;
        
        return similarity;
    }

    // Update user preferences based on interactions
    updatePreferences(interactionType, productData) {
        switch (interactionType) {
            case 'view':
                this.preferences.viewed_products = this.preferences.viewed_products || [];
                if (!this.preferences.viewed_products.includes(productData.product_id)) {
                    this.preferences.viewed_products.push(productData.product_id);
                }
                break;
                
            case 'cart_add':
                this.preferences.cart_products = this.preferences.cart_products || [];
                if (!this.preferences.cart_products.includes(productData.product_id)) {
                    this.preferences.cart_products.push(productData.product_id);
                }
                break;
                
            case 'purchase':
                this.preferences.purchased_products = this.preferences.purchased_products || [];
                if (!this.preferences.purchased_products.includes(productData.product_id)) {
                    this.preferences.purchased_products.push(productData.product_id);
                }
                break;
        }
        
        this.saveUserPreferences();
    }
}

// Global recommendation engine instance
let recommendationEngine;

// Initialize recommendation engine when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Check if user is logged in (this would be set by PHP)
    const userId = document.body.dataset.userId || null;
    recommendationEngine = new RecommendationEngine();
    recommendationEngine.init(userId);
    
    // Track product views on product pages
    if (window.location.pathname.includes('product_details.php')) {
        const productId = new URLSearchParams(window.location.search).get('id');
        const productName = document.querySelector('.product-title')?.textContent;
        const category = document.querySelector('.product-category')?.textContent;
        
        if (productId && productName) {
            recommendationEngine.trackProductView(productId, productName, category);
        }
    }
});

// Function to load recommendations (called from PHP pages)
async function loadRecommendations(type = 'personalized') {
    if (!recommendationEngine) {
        console.error('Recommendation engine not initialized');
        return;
    }

    const container = document.getElementById('recommendations-container');
    if (!container) return;

    container.innerHTML = '<div class="spinner"></div>';

    try {
        const recommendations = await recommendationEngine.getRecommendations(type, 6);
        
        if (recommendations.length === 0) {
            container.innerHTML = '<p style="text-align: center; grid-column: 1/-1;">No recommendations available at the moment.</p>';
            return;
        }

        container.innerHTML = recommendations.map(product => `
            <div class="product-card">
                <img src="${product.image || 'https://via.placeholder.com/280x200?text=Product'}" 
                     alt="${product.name}" class="product-image">
                <div class="product-info">
                    <h3 class="product-title">${product.name}</h3>
                    <p class="product-description">${product.description ? product.description.substring(0, 100) + '...' : ''}</p>
                    <div class="product-price">$${parseFloat(product.price).toFixed(2)}</div>
                    <div class="product-actions">
                        <a href="products/product_details.php?id=${product.product_id}" class="btn">View Details</a>
                        <button class="btn btn-secondary" onclick="addToCart(${product.product_id})">Add to Cart</button>
                    </div>
                </div>
            </div>
        `).join('');
    } catch (error) {
        console.error('Error loading recommendations:', error);
        container.innerHTML = '<p style="text-align: center; grid-column: 1/-1;">Failed to load recommendations.</p>';
    }
}

// Function to add product to cart
function addToCart(productId) {
    if (!recommendationEngine) {
        console.error('Recommendation engine not initialized');
        return;
    }

    // Track cart addition
    const productName = event.target.closest('.product-card').querySelector('.product-title').textContent;
    const category = event.target.closest('.product-card').querySelector('.product-category')?.textContent;
    
    recommendationEngine.trackCartAddition(productId, productName, category);
    
    // Send AJAX request to add to cart
    fetch('api/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId,
            quantity: 1
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update cart count in header
            updateCartCount(data.cart_count);
            
            // Show success message
            showNotification('Product added to cart!', 'success');
        } else {
            showNotification(data.message || 'Failed to add product to cart', 'error');
        }
    })
    .catch(error => {
        console.error('Error adding to cart:', error);
        showNotification('Failed to add product to cart', 'error');
    });
}

// Update cart count in header
function updateCartCount(count) {
    const cartIcon = document.querySelector('.cart-icon');
    const cartCount = cartIcon.querySelector('.cart-count');
    
    if (count > 0) {
        if (cartCount) {
            cartCount.textContent = count;
        } else {
            const newCount = document.createElement('span');
            newCount.className = 'cart-count';
            newCount.textContent = count;
            cartIcon.appendChild(newCount);
        }
    } else if (cartCount) {
        cartCount.remove();
    }
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.textContent = message;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.maxWidth = '300px';
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Export for global use
window.recommendationEngine = recommendationEngine;
window.loadRecommendations = loadRecommendations;
window.addToCart = addToCart;
