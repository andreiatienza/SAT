// Function to reset filters
        function resetFilters() {
            document.getElementById('sdg_filter').value = '';
            document.getElementById('search_term').value = '';
            document.getElementById('filterForm').submit();
        }
        
        // Optional: Add animation to the filter container on page load
        document.addEventListener('DOMContentLoaded', function() {
            const filterContainer = document.querySelector('.filter-container');
            filterContainer.style.opacity = '0';
            filterContainer.style.transform = 'translateY(-20px)';
            
            setTimeout(() => {
                filterContainer.style.transition = 'all 0.4s ease';
                filterContainer.style.opacity = '1';
                filterContainer.style.transform = 'translateY(0)';
            }, 100);
            
            // Add debounce to search input
            const searchInput = document.getElementById('search_term');
            let debounceTimer;
            
            searchInput.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    document.getElementById('filterForm').submit();
                }, 500); // Submit after 500ms of inactivity
            });
            
            // Auto-submit on SDG filter change
            document.getElementById('sdg_filter').addEventListener('change', function() {
                document.getElementById('filterForm').submit();
            });
        });