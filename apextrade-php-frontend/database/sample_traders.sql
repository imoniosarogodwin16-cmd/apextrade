-- Sample Traders Data
-- Import this after schema.sql to populate with sample traders

USE apextrade;

-- Insert sample traders
INSERT INTO traders (username, display_name, avatar, bio, risk_level, roi_30d, total_roi, pnl, win_rate, aum, copiers_count, created_at, updated_at) VALUES
('arielle60', 'Arielle Johnson', NULL, 'Experienced futures trader with 8+ years in crypto markets.', 'Medium', 24.30, 145.20, 12500.00, 74.50, 4250000.00, 2847, NOW(), NOW()),
('walker.lang', 'Walker Lang', NULL, 'Blockchain enthusiast and DeFi specialist. Focus on long-term growth.', 'Low', 18.70, 112.80, 9800.00, 68.90, 3180000.00, 1923, NOW(), NOW()),
('brent_rodriguez', 'Brent Rodriguez', NULL, 'Aggressive trader targeting high-growth altcoins.', 'High', 42.50, 198.40, 18500.00, 62.30, 2850000.00, 1456, NOW(), NOW()),
('james.wilson', 'James Wilson', NULL, 'Bitcoin maximalist with proven track record.', 'Low', 16.20, 98.50, 8200.00, 71.20, 5120000.00, 3245, NOW(), NOW()),
('emma_thompson', 'Emma Thompson', NULL, 'Ethereum ecosystem specialist. Expert in Layer 2 solutions.', 'Medium', 21.80, 132.70, 11200.00, 69.80, 3890000.00, 2156, NOW(), NOW()),
('michael.chang', 'Michael Chang', NULL, 'Altcoin specialist hunting hidden gems.', 'High', 35.60, 165.30, 15800.00, 64.70, 1950000.00, 987, NOW(), NOW()),
('lisa_martinez', 'Lisa Martinez', NULL, 'Risk-averse trader focusing on stablecoins and yield farming.', 'Low', 12.50, 82.40, 6500.00, 76.30, 2780000.00, 1654, NOW(), NOW()),
('david.park', 'David Park', NULL, 'Momentum trader riding market trends. Fast-paced trading style.', 'High', 32.80, 172.90, 17200.00, 66.50, 3240000.00, 1823, NOW(), NOW()),
('jennifer_kim', 'Jennifer Kim', NULL, 'Swing trader with exceptional timing. Balance between risk and reward.', 'Medium', 22.40, 138.60, 11800.00, 72.10, 4050000.00, 2478, NOW(), NOW()),
('robert.lee', 'Robert Lee', NULL, 'Quantitative analyst using algorithmic strategies.', 'Medium', 25.60, 152.30, 12900.00, 70.40, 3650000.00, 2134, NOW(), NOW());

-- Insert sample performance history for first 3 traders (last 30 days)
INSERT INTO performance_history (trader_id, timestamp, value, daily_return, created_at, updated_at)
SELECT 
    t.id,
    DATE_SUB(NOW(), INTERVAL n DAY),
    100 + (RAND() * 50 - 25) * (t.roi_30d / 30) * n,
    (RAND() * 10 - 5) * (t.roi_30d / 30),
    NOW(),
    NOW()
FROM traders t
CROSS JOIN (
    SELECT 0 AS n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
    UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
    UNION SELECT 11 UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15
    UNION SELECT 16 UNION SELECT 17 UNION SELECT 18 UNION SELECT 19 UNION SELECT 20
    UNION SELECT 21 UNION SELECT 22 UNION SELECT 23 UNION SELECT 24 UNION SELECT 25
    UNION SELECT 26 UNION SELECT 27 UNION SELECT 28 UNION SELECT 29 UNION SELECT 30
) AS numbers
WHERE t.id <= 3
ORDER BY t.id, n;

-- Insert sample open positions for first 3 traders
INSERT INTO open_positions (trader_id, pair, side, entry_price, current_price, size, pnl, pnl_percentage, entry_time, created_at, updated_at) VALUES
(1, 'BTC/USDT', 'Long', 65000.00, 67420.00, 1.5, 3630.00, 3.72, DATE_SUB(NOW(), INTERVAL 5 DAY), NOW(), NOW()),
(1, 'ETH/USDT', 'Long', 3400.00, 3521.00, 10.0, 1210.00, 3.56, DATE_SUB(NOW(), INTERVAL 3 DAY), NOW(), NOW()),
(2, 'BTC/USDT', 'Long', 66000.00, 67420.00, 0.8, 1136.00, 2.15, DATE_SUB(NOW(), INTERVAL 7 DAY), NOW(), NOW()),
(2, 'SOL/USDT', 'Long', 165.00, 178.90, 50.0, 695.00, 8.42, DATE_SUB(NOW(), INTERVAL 2 DAY), NOW(), NOW()),
(3, 'ETH/USDT', 'Long', 3200.00, 3521.00, 15.0, 4815.00, 10.03, DATE_SUB(NOW(), INTERVAL 1 DAY), NOW(), NOW()),
(3, 'BNB/USDT', 'Short', 420.00, 412.30, 25.0, 192.50, 1.83, DATE_SUB(NOW(), INTERVAL 4 HOUR), NOW(), NOW());

-- Insert sample trade history for first 3 traders
INSERT INTO trade_history (trader_id, pair, side, entry_price, exit_price, size, pnl, pnl_percentage, entry_time, exit_time, created_at, updated_at) VALUES
(1, 'BTC/USDT', 'Long', 62000.00, 65000.00, 2.0, 6000.00, 4.84, DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY), NOW(), NOW()),
(1, 'ETH/USDT', 'Long', 3100.00, 3400.00, 20.0, 6000.00, 9.68, DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 15 DAY), NOW(), NOW()),
(1, 'SOL/USDT', 'Short', 185.00, 175.00, 100.0, 1000.00, 5.41, DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY), NOW(), NOW()),
(2, 'BTC/USDT', 'Long', 60000.00, 64000.00, 1.5, 6000.00, 6.67, DATE_SUB(NOW(), INTERVAL 25 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY), NOW(), NOW()),
(2, 'ETH/USDT', 'Long', 3000.00, 3300.00, 15.0, 4500.00, 10.00, DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 22 DAY), NOW(), NOW()),
(3, 'BTC/USDT', 'Long', 58000.00, 66000.00, 2.5, 20000.00, 13.79, DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY), NOW(), NOW()),
(3, 'ETH/USDT', 'Short', 3600.00, 3200.00, 25.0, 10000.00, 11.11, DATE_SUB(NOW(), INTERVAL 18 DAY), DATE_SUB(NOW(), INTERVAL 14 DAY), NOW(), NOW()),
(3, 'XRP/USDT', 'Long', 0.55, 0.62, 10000.0, 700.00, 12.73, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), NOW(), NOW());

-- Verify data was inserted
SELECT 
    'Traders' AS table_name, 
    COUNT(*) AS count 
FROM traders
UNION ALL
SELECT 
    'Performance History' AS table_name, 
    COUNT(*) AS count 
FROM performance_history
UNION ALL
SELECT 
    'Open Positions' AS table_name, 
    COUNT(*) AS count 
FROM open_positions
UNION ALL
SELECT 
    'Trade History' AS table_name, 
    COUNT(*) AS count 
FROM trade_history;
