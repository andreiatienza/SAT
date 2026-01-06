console.log('backButtonFilter.js loaded');
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM Content Loaded');
    
    // Get all back buttons with the class 'back-button'
    const backButtons = document.querySelectorAll('.back-button[data-preserve-filters="true"]');
    console.log('Found back buttons:', backButtons.length);
    
    backButtons.forEach(button => {
        // Get parameters from data attributes
        const sdgFilter = button.getAttribute('data-sdg-filter');
        const searchTerm = button.getAttribute('data-search-term');
        
        // Log the parameters from data attributes
        console.log('Parameters from data attributes:', {
            sdgFilter,
            searchTerm
        });
        
        // Build the back URL with parameters
        let backUrl = '/admin/edit/student';
        const params = [];
        
        if (sdgFilter) {
            params.push('sdg_filter=' + encodeURIComponent(sdgFilter));
        }
        
        if (searchTerm) {
            params.push('search_term=' + encodeURIComponent(searchTerm));
        }
        
        // Add parameters to URL if they exist
        if (params.length > 0) {
            backUrl += '?' + params.join('&');
        }
        
        // Log the constructed back URL for debugging
        console.log('Constructed back URL:', backUrl);
        
        // Update the button's href
        button.href = backUrl;
        
        // Add click event listener to handle the navigation explicitly
        button.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('Back button clicked, navigating to:', this.href);
            window.location.href = this.href;
        });
    });
});