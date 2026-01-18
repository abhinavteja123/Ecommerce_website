document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-input');
    const searchResults = document.getElementById('search-results');
    let debounceTimer;

    // Show/hide search results container
    searchInput.addEventListener('focus', () => {
        searchResults.style.display = 'block';
    });

    document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
            searchResults.style.display = 'none';
        }
    });

    // Handle Enter key press
    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const query = e.target.value.trim();
            if (query.length > 0) {
                searchResults.style.display = 'block';
                searchResults.innerHTML = '<div class="search-loading">Searching...</div>';
                performSearch(query);
            }
        }
    });

    // Handle search input
    searchInput.addEventListener('input', function(e) {
        const query = e.target.value.trim();
        
        // Clear previous timer
        clearTimeout(debounceTimer);
        
        // Clear results if query is empty
        if (query.length === 0) {
            searchResults.innerHTML = '';
            return;
        }

        // Show loading state
        searchResults.innerHTML = '<div class="search-loading">Searching...</div>';
        
        // Debounce the search request
        debounceTimer = setTimeout(() => {
            performSearch(query);
        }, 300);
    });

    // Perform the search request
    function performSearch(query) {
        fetch(`/search.php?query=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    throw new Error(data.message);
                }
                displayResults(data.results);
            })
            .catch(error => {
                searchResults.innerHTML = `
                    <div class="search-error">
                        <p>An error occurred while searching. Please try again.</p>
                        <small>${error.message}</small>
                    </div>
                `;
            });
    }

    // Display search results
    function displayResults(results) {
        if (!results.brands.length && !results.products.length) {
            searchResults.innerHTML = '<div class="no-results">No results found</div>';
            return;
        }

        let html = '';

        // Display brand results
        if (results.brands.length > 0) {
            html += `
                <div class="search-section">
                    <h3>Brands</h3>
                    ${results.brands.map(brand => `
                        <a href="/brand.php?id=${brand.id}" class="search-item brand-item">
                            ${brand.name}
                        </a>
                    `).join('')}
                </div>
            `;
        }

        // Display product results
        if (results.products.length > 0) {
            html += `
                <div class="search-section">
                    <h3>Products</h3>
                    ${results.products.map(product => `
                        <a href="/product.php?id=${product.id}" class="search-item product-item">
                            <div class="product-image">
                                <img src="/${product.image}" alt="${product.name}">
                            </div>
                            <div class="product-info">
                                <div class="product-name">${product.name}</div>
                                <div class="product-brand">${product.brand_name}</div>
                                <div class="product-price">$${product.price}</div>
                            </div>
                        </a>
                    `).join('')}
                </div>
            `;
        }

        searchResults.innerHTML = html;
    }
}); 