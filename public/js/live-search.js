/**
 * Live Search Module
 * Provides autocomplete functionality for search inputs
 */

function initLiveSearch(inputId, resultsId, searchUrl, renderItem, onSelect) {
    const input = document.getElementById(inputId);
    const results = document.getElementById(resultsId);

    if (!input || !results) {
        console.warn('Live search elements not found:', inputId, resultsId);
        return;
    }

    let debounceTimer = null;
    let currentRequest = null;

    // Debounce function
    function debounce(func, wait) {
        return function(...args) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => func.apply(this, args), wait);
        };
    }

    // Search function
    async function performSearch(query) {
        if (query.length < 2) {
            hideResults();
            return;
        }

        // Cancel previous request
        if (currentRequest) {
            currentRequest.abort();
        }

        const controller = new AbortController();
        currentRequest = controller;

        try {
            const response = await fetch(`${searchUrl}?q=${encodeURIComponent(query)}`, {
                signal: controller.signal
            });

            if (!response.ok) throw new Error('Search failed');

            const data = await response.json();
            displayResults(data);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('Search error:', error);
                hideResults();
            }
        }
    }

    // Display results
    function displayResults(items) {
        if (items.length === 0) {
            results.innerHTML = '<div class="no-results">Aucun résultat</div>';
            results.classList.add('active');
            return;
        }

        results.innerHTML = items.map(item => {
            return `<div class="search-result-item" data-item='${JSON.stringify(item)}'>
                ${renderItem(item)}
            </div>`;
        }).join('');

        results.classList.add('active');

        // Add click handlers
        results.querySelectorAll('.search-result-item').forEach(el => {
            el.addEventListener('click', function() {
                const item = JSON.parse(this.dataset.item);
                onSelect(item);
            });
        });
    }

    // Hide results
    function hideResults() {
        results.classList.remove('active');
        results.innerHTML = '';
    }

    // Event listeners
    const debouncedSearch = debounce(performSearch, 300);

    input.addEventListener('input', function() {
        debouncedSearch(this.value.trim());
    });

    input.addEventListener('focus', function() {
        if (this.value.trim().length >= 2) {
            performSearch(this.value.trim());
        }
    });

    // Close on click outside
    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !results.contains(e.target)) {
            hideResults();
        }
    });

    // Keyboard navigation
    input.addEventListener('keydown', function(e) {
        const items = results.querySelectorAll('.search-result-item');
        const activeItem = results.querySelector('.search-result-item.active');
        let activeIndex = Array.from(items).indexOf(activeItem);

        switch (e.key) {
            case 'ArrowDown':
                e.preventDefault();
                if (activeItem) {
                    activeItem.classList.remove('active');
                }
                activeIndex = Math.min(activeIndex + 1, items.length - 1);
                if (items[activeIndex]) {
                    items[activeIndex].classList.add('active');
                    items[activeIndex].scrollIntoView({ block: 'nearest' });
                }
                break;

            case 'ArrowUp':
                e.preventDefault();
                if (activeItem) {
                    activeItem.classList.remove('active');
                }
                activeIndex = Math.max(activeIndex - 1, 0);
                if (items[activeIndex]) {
                    items[activeIndex].classList.add('active');
                    items[activeIndex].scrollIntoView({ block: 'nearest' });
                }
                break;

            case 'Enter':
                if (activeItem) {
                    e.preventDefault();
                    const item = JSON.parse(activeItem.dataset.item);
                    onSelect(item);
                }
                break;

            case 'Escape':
                hideResults();
                break;
        }
    });
}

// Export for use
if (typeof window !== 'undefined') {
    window.initLiveSearch = initLiveSearch;
}
