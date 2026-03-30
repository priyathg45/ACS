/**
 * Cache Control Utility Functions
 * Provides consistent cache prevention across all pages
 */

// Default fetch options with comprehensive cache control
const NO_CACHE_FETCH_OPTIONS = {
    cache: 'no-store',
    headers: {
        'Cache-Control': 'no-cache, no-store, must-revalidate',
        'Pragma': 'no-cache',
        'Expires': '0'
    }
};

/**
 * Enhanced fetch function with automatic cache control
 * @param {string} url - The URL to fetch
 * @param {object} options - Additional fetch options
 * @returns {Promise} - Fetch promise with cache control applied
 */
function fetchWithNoCaching(url, options = {}) {
    // Merge provided options with cache control options
    const mergedOptions = {
        ...NO_CACHE_FETCH_OPTIONS,
        ...options,
        headers: {
            ...NO_CACHE_FETCH_OPTIONS.headers,
            ...(options.headers || {})
        }
    };
    
    return fetch(url, mergedOptions);
}

/**
 * Prevent browser back/forward cache (bfcache)
 * Call this function on pages that need to always reload fresh data
 */
function preventBrowserCaching() {
    // Handle page show event to refresh data when navigating back
    window.addEventListener('pageshow', (event) => {
        // Check if the page is being shown from the cache
        if (event.persisted) {
            // Reload the page to get fresh data
            window.location.reload();
        }
    });
    
    // Additional browser cache prevention
    window.addEventListener('beforeunload', () => {
        // Clear any potential caches
        if ('caches' in window) {
            caches.keys().then(names => {
                names.forEach(name => {
                    caches.delete(name);
                });
            });
        }
    });
}

/**
 * Initialize cache control for the page
 * Call this function in DOMContentLoaded event
 */
function initializeCacheControl() {
    preventBrowserCaching();
    
    // Add timestamp to all forms to prevent form resubmission caching
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        const timestampInput = document.createElement('input');
        timestampInput.type = 'hidden';
        timestampInput.name = '_timestamp';
        timestampInput.value = Date.now();
        form.appendChild(timestampInput);
    });
}

// Auto-initialize when the script loads
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeCacheControl);
} else {
    initializeCacheControl();
}