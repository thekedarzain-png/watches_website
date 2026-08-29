jQuery(document).ready(function ($) {
    function fetchWatchResults() {
        var name = $('#search-name').val();
        var brand = $('#search-brand').val();
        var category = $('#search-category').val();
        var minPrice = $('#search-min-price').val();
        var maxPrice = $('#search-max-price').val();

        $.ajax({
            url: '../admin/watch_search.php',
            method: 'GET',
            data: {
                name: name,
                brand: brand,
                category: category,
                min_price: minPrice,
                max_price: maxPrice
            },
            success: function (response) {
                $('#watch-search-results').html(response);
                var rows = $(response).filter('tr');
                var matchCount = rows.length;
                if (matchCount === 1 && rows.first().find('td[colspan="7"]').length) {
                    matchCount = 0;
                }
                $('#watch-search-count').text(matchCount);
            },
            error: function () {
                $('#watch-search-results').html('<tr><td colspan="7" class="text-center text-danger">Unable to load search results.</td></tr>');
                $('#watch-search-count').text('0');
            }
        });
    }

    function resetFilters() {
        $('#search-name').val('');
        $('#search-brand').val('');
        $('#search-category').val('');
        $('#search-min-price').val('');
        $('#search-max-price').val('');
        fetchWatchResults();
    }

    $('#search-name, #search-brand, #search-category, #search-min-price, #search-max-price').on('input change', function () {
        fetchWatchResults();
    });

    $('#watch-search-clear').on('click', function (event) {
        event.preventDefault();
        resetFilters();
    });
});
