// API Client for frontend JavaScript with comprehensive error handling
class Api {
    constructor(baseUrl) {
        this.baseUrl = baseUrl;
        this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    }
    
    /**
     * Handle API errors with user-friendly messages and logging
     * @param {number} status HTTP status code
     * @param {object} responseData Response body data
     * @param {string} endpoint The API endpoint
     * @returns {object} Error details
     */
    handleError(status, responseData, endpoint) {
        let message = 'An error occurred. Please try again later.';
        let userMessage = message;
        const details = {
            status: status,
            endpoint: endpoint,
            timestamp: new Date().toISOString(),
            responseData: responseData
        };

        // Log error to console for debugging
        console.error('[API Error]', details);

        // Handle specific HTTP status codes
        switch (status) {
            case 400:
                userMessage = responseData?.message || 'Invalid request. Please check your input.';
                message = `Bad Request: ${userMessage}`;
                break;
            
            case 401:
                userMessage = 'Your session has expired. Please log in again.';
                message = 'Unauthorized: Session expired';
                // Auto-logout on 401
                this.handleUnauthorized();
                return { status, message, userMessage, details, isAuthError: true };
            
            case 403:
                userMessage = 'You do not have permission to access this resource.';
                message = 'Forbidden: Permission denied';
                break;
            
            case 404:
                userMessage = 'The requested resource was not found.';
                message = 'Not Found: Resource does not exist';
                break;
            
            case 409:
                userMessage = responseData?.message || 'The action could not be completed due to a conflict.';
                message = `Conflict: ${userMessage}`;
                break;
            
            case 422:
                // Validation errors
                if (responseData?.errors) {
                    const errors = Object.values(responseData.errors).flat();
                    userMessage = errors.length === 1 
                        ? errors[0] 
                        : 'Please check your input: ' + errors.join(', ');
                }
                message = `Validation Error: ${userMessage}`;
                break;
            
            case 429:
                userMessage = 'Too many requests. Please wait a moment and try again.';
                message = 'Rate Limited: Too many requests';
                break;
            
            case 500:
                userMessage = 'Server error occurred. Please try again later or contact support.';
                message = 'Server Error: Internal server error';
                break;
            
            case 503:
                userMessage = 'The service is currently unavailable. Please try again later.';
                message = 'Service Unavailable: Maintenance or overload';
                break;
            
            default:
                if (status >= 500) {
                    userMessage = 'A server error occurred. Please try again later.';
                    message = `Server Error (${status}): ${responseData?.message || 'Unknown'}`;
                } else if (status >= 400) {
                    userMessage = responseData?.message || 'Request failed. Please try again.';
                    message = `Client Error (${status}): ${userMessage}`;
                }
        }

        console.error('[API Error Details]', {
            status,
            message,
            userMessage,
            endpoint,
            fullResponse: responseData
        });

        return { status, message, userMessage, details };
    }

    /**
     * Handle 401 Unauthorized errors - auto-logout
     */
    handleUnauthorized() {
        console.warn('[Auth Error] Session invalid or expired - redirecting to login');
        
        // Show warning toast
        if (typeof showToast === 'function') {
            showToast('Your session has expired. Redirecting to login...', 'warning');
        }
        
        // Redirect to login after brief delay
        setTimeout(() => {
            window.location.href = '/admin/index.php';
        }, 1500);
    }

    /**
     * Validate response before processing
     * @param {Response} response Fetch response object
     * @param {string} endpoint The API endpoint
     * @returns {Promise<object>} Validated response data
     */
    async validateResponse(response, endpoint) {
        let responseData = {};
        
        try {
            const contentType = response.headers.get('content-type');
            if (contentType && contentType.includes('application/json')) {
                responseData = await response.json();
            } else {
                responseData = { message: response.statusText };
            }
        } catch (parseError) {
            console.error('[API Response Parse Error]', {
                endpoint,
                status: response.status,
                parseError: parseError.message
            });
            responseData = { message: 'Invalid response format from server' };
        }

        // Check if response is not OK
        if (!response.ok) {
            const errorInfo = this.handleError(response.status, responseData, endpoint);
            throw errorInfo;
        }

        return responseData;
    }
    
    /**
     * Make an API request with comprehensive error handling
     * @param {string} method HTTP method
     * @param {string} endpoint API endpoint
     * @param {object} data Request body data (for POST/PUT)
     * @returns {Promise<object>} Response data or error object
     */
    async request(method, endpoint, data = null) {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            timeout: 30000, // 30 second timeout
        };
        
        if (data && method !== 'GET') {
            options.body = JSON.stringify({ ...data, csrf_token: this.csrfToken });
        }
        
        try {
            // Add request timeout
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), options.timeout);
            options.signal = controller.signal;

            const response = await fetch(this.baseUrl + endpoint, options);
            clearTimeout(timeoutId);

            const responseData = await this.validateResponse(response, endpoint);

            return {
                success: true,
                status: response.status,
                data: responseData,
            };
        } catch (error) {
            // Handle different error types
            if (error.isAuthError) {
                // Authentication error - already handled
                return {
                    success: false,
                    status: error.status,
                    error: error.userMessage,
                    message: error.message,
                    isAuthError: true
                };
            }

            if (error.name === 'AbortError') {
                const timeoutError = {
                    success: false,
                    status: 0,
                    error: 'Request timeout. Please check your connection and try again.',
                    message: 'Request Timeout: The server took too long to respond'
                };
                console.error('[API Timeout Error]', timeoutError);
                return timeoutError;
            }

            if (error.status && error.userMessage) {
                // Error from handleError
                return {
                    success: false,
                    status: error.status,
                    error: error.userMessage,
                    message: error.message
                };
            }

            // Network or other errors
            const networkError = {
                success: false,
                status: 0,
                error: 'Network error. Please check your connection and try again.',
                message: `Network Error: ${error.message}`
            };
            console.error('[API Network Error]', networkError);
            return networkError;
        }
    }
    
    /**
     * GET request
     * @param {string} endpoint API endpoint
     * @returns {Promise<object>} Response data
     */
    get(endpoint) {
        return this.request('GET', endpoint);
    }
    
    /**
     * POST request
     * @param {string} endpoint API endpoint
     * @param {object} data Request body
     * @returns {Promise<object>} Response data
     */
    post(endpoint, data) {
        return this.request('POST', endpoint, data);
    }
    
    /**
     * PUT request
     * @param {string} endpoint API endpoint
     * @param {object} data Request body
     * @returns {Promise<object>} Response data
     */
    put(endpoint, data) {
        return this.request('PUT', endpoint, data);
    }
    
    /**
     * DELETE request
     * @param {string} endpoint API endpoint
     * @returns {Promise<object>} Response data
     */
    delete(endpoint) {
        return this.request('DELETE', endpoint);
    }
}
