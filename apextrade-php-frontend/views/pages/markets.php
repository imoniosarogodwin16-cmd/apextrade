<div class="markets-page">
    <h1>Markets</h1>
    
    <!-- TradingView Widget -->
    <div class="section" style="margin-bottom: 2rem;">
        <h2 style="margin-bottom: 1rem;">Live Chart</h2>
        <div class="tradingview-widget-container">
            <div id="tradingview_abc123"></div>
            <script type="text/javascript" src="https://s3.tradingview.com/tv.js"></script>
            <script type="text/javascript">
            new TradingView.widget({
                "width": "100%",
                "height": "500",
                "symbol": "BINANCE:BTCUSDT",
                "interval": "1",
                "timezone": "Etc/UTC",
                "theme": localStorage.getItem('theme') === 'dark' ? "dark" : "light",
                "style": "1",
                "locale": "en",
                "toolbar_bg": "#f1f3f6",
                "enable_publishing": false,
                "withdateranges": true,
                "hide_side_toolbar": false,
                "allow_symbol_change": true,
                "details": true,
                "studies": [],
                "show_popup_button": true,
                "popup_width": "1000",
                "popup_height": "650",
                "container_id": "tradingview_abc123"
            });
            </script>
        </div>
    </div>

    <!-- Page Controls -->
    <div class="page-controls">
        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="?filter=" class="filter-tab <?= empty($params['filter']) ? 'active' : '' ?>">All</a>
            <a href="?filter=gainers" class="filter-tab <?= ($params['filter'] ?? '') === 'gainers' ? 'active' : '' ?>">Gainers</a>
            <a href="?filter=losers" class="filter-tab <?= ($params['filter'] ?? '') === 'losers' ? 'active' : '' ?>">Losers</a>
        </div>
        
        <!-- Search Form -->
        <form method="GET" action="/markets" class="search-form">
            <input type="hidden" name="filter" value="<?= e($params['filter'] ?? '') ?>">
            <input type="hidden" name="sort" value="<?= e($params['sort'] ?? '') ?>">
            <input 
                type="text" 
                name="search" 
                placeholder="Search markets..." 
                value="<?= e($params['search'] ?? '') ?>"
            >
            <button type="submit" class="btn btn-secondary">Search</button>
        </form>
    </div>
    
    <!-- Markets Table -->
    <?php if (!empty($markets)): ?>
        <div class="table-container">
            <table class="markets-table">
                <thead>
                    <tr>
                        <th>
                            <a href="<?= buildSortUrl('symbol', $params) ?>" data-sortable="symbol">
                                Pair
                                <?php if (($params['sort'] ?? '') === 'symbol'): ?>
                                    <span class="sort-icon"><?= ($params['direction'] ?? '') === 'asc' ? '▲' : '▼' ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= buildSortUrl('price', $params) ?>" data-sortable="price">
                                Price
                                <?php if (($params['sort'] ?? '') === 'price'): ?>
                                    <span class="sort-icon"><?= ($params['direction'] ?? '') === 'asc' ? '▲' : '▼' ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= buildSortUrl('change_24h', $params) ?>" data-sortable="change_24h">
                                24h Change
                                <?php if (($params['sort'] ?? '') === 'change_24h'): ?>
                                    <span class="sort-icon"><?= ($params['direction'] ?? '') === 'asc' ? '▲' : '▼' ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= buildSortUrl('volume_24h', $params) ?>" data-sortable="volume_24h">
                                24h Volume
                                <?php if (($params['sort'] ?? '') === 'volume_24h'): ?>
                                    <span class="sort-icon"><?= ($params['direction'] ?? '') === 'asc' ? '▲' : '▼' ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th>
                            <a href="<?= buildSortUrl('market_cap', $params) ?>" data-sortable="market_cap">
                                Market Cap
                                <?php if (($params['sort'] ?? '') === 'market_cap'): ?>
                                    <span class="sort-icon"><?= ($params['direction'] ?? '') === 'asc' ? '▲' : '▼' ?></span>
                                <?php endif; ?>
                            </a>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($markets as $market): ?>
                        <tr>
                            <td><strong><?= e($market['symbol']) ?></strong></td>
                            <td>$<?= number_format($market['price'], 2) ?></td>
                            <td class="<?= $market['change_24h'] >= 0 ? 'positive' : 'negative' ?>">
                                <?= $market['change_24h'] >= 0 ? '+' : '' ?><?= number_format($market['change_24h'], 2) ?>%
                            </td>
                            <td>$<?= number_format($market['volume_24h'], 0) ?></td>
                            <td>$<?= number_format($market['market_cap'], 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($pagination && $pagination['last_page'] > 1): ?>
            <div class="pagination">
                <?php if ($pagination['current_page'] > 1): ?>
                    <a href="<?= buildPageUrl($pagination['current_page'] - 1, $params) ?>" class="btn btn-secondary">Previous</a>
                <?php endif; ?>
                
                <span class="page-info">Page <?= $pagination['current_page'] ?> of <?= $pagination['last_page'] ?></span>
                
                <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                    <a href="<?= buildPageUrl($pagination['current_page'] + 1, $params) ?>" class="btn btn-secondary">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <p class="no-data">No markets found</p>
    <?php endif; ?>
</div>

<?php
// Helper function to build sort URL
function buildSortUrl(string $column, array $params): string {
    $currentSort = $params['sort'] ?? '';
    $currentDirection = $params['direction'] ?? 'asc';
    
    $newDirection = ($currentSort === $column && $currentDirection === 'asc') ? 'desc' : 'asc';
    
    $query = [
        'sort' => $column,
        'direction' => $newDirection,
        'filter' => $params['filter'] ?? '',
        'search' => $params['search'] ?? '',
        'page' => $params['page'] ?? 1,
    ];
    
    return '/markets?' . http_build_query(array_filter($query));
}

// Helper function to build page URL
function buildPageUrl(int $page, array $params): string {
    $query = [
        'page' => $page,
        'sort' => $params['sort'] ?? '',
        'direction' => $params['direction'] ?? '',
        'filter' => $params['filter'] ?? '',
        'search' => $params['search'] ?? '',
    ];
    
    return '/markets?' . http_build_query(array_filter($query));
}
?>
