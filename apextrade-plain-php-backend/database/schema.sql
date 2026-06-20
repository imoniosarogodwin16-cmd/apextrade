USE if0_42225296_osas;

SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(255) NOT NULL,
  middle_name VARCHAR(255) NULL,
  last_name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  username VARCHAR(255) NOT NULL UNIQUE,
  phone VARCHAR(30) NULL,
  gender VARCHAR(30) NULL,
  country VARCHAR(100) NULL,
  avatar VARCHAR(255) NULL,
  bio TEXT NULL,
  password VARCHAR(255) NOT NULL,
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  email_verified_at TIMESTAMP NULL,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_access_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tokenable_type VARCHAR(255) NOT NULL,
  tokenable_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  token VARCHAR(64) NOT NULL UNIQUE,
  abilities TEXT NULL,
  last_used_at TIMESTAMP NULL,
  expires_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX personal_access_tokens_tokenable_index (tokenable_type, tokenable_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS traders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(255) NOT NULL,
  display_name VARCHAR(255) NULL,
  avatar VARCHAR(255) NULL,
  bio TEXT NULL,
  risk_level VARCHAR(20) NOT NULL DEFAULT 'medium',
  roi_30d DECIMAL(10,4) NOT NULL DEFAULT 0,
  total_roi DECIMAL(10,4) NOT NULL DEFAULT 0,
  pnl DECIMAL(15,2) NOT NULL DEFAULT 0,
  win_rate DECIMAL(7,4) NOT NULL DEFAULT 0,
  aum DECIMAL(20,2) NOT NULL DEFAULT 0,
  copiers_count INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX traders_risk_level_index (risk_level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS market_pairs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  symbol VARCHAR(255) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  price DECIMAL(20,8) NOT NULL DEFAULT 0,
  change_24h DECIMAL(10,4) NOT NULL DEFAULT 0,
  volume_24h DECIMAL(20,2) NOT NULL DEFAULT 0,
  market_cap DECIMAL(20,2) NOT NULL DEFAULT 0,
  sparkline_data JSON NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS portfolios (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  total_value DECIMAL(15,2) NOT NULL DEFAULT 0,
  daily_pnl DECIMAL(15,2) NOT NULL DEFAULT 0,
  total_pnl DECIMAL(15,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS copies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  portfolio_id BIGINT UNSIGNED NOT NULL,
  trader_id BIGINT UNSIGNED NOT NULL,
  allocation DECIMAL(15,2) NOT NULL DEFAULT 0,
  current_value DECIMAL(15,2) NOT NULL DEFAULT 0,
  total_roi DECIMAL(10,4) NOT NULL DEFAULT 0,
  daily_pnl DECIMAL(15,2) NOT NULL DEFAULT 0,
  stop_loss_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  auto_protection_enabled TINYINT(1) NOT NULL DEFAULT 0,
  copy_start_date TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY copies_portfolio_trader_unique (portfolio_id, trader_id),
  FOREIGN KEY (portfolio_id) REFERENCES portfolios(id) ON DELETE CASCADE,
  FOREIGN KEY (trader_id) REFERENCES traders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS trade_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trader_id BIGINT UNSIGNED NOT NULL,
  pair VARCHAR(255) NOT NULL,
  side VARCHAR(20) NOT NULL,
  entry_price DECIMAL(20,8) NOT NULL DEFAULT 0,
  exit_price DECIMAL(20,8) NULL,
  size DECIMAL(15,2) NOT NULL DEFAULT 0,
  pnl DECIMAL(15,2) NOT NULL DEFAULT 0,
  pnl_percentage DECIMAL(10,4) NOT NULL DEFAULT 0,
  entry_time TIMESTAMP NULL,
  exit_time TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (trader_id) REFERENCES traders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS open_positions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trader_id BIGINT UNSIGNED NOT NULL,
  pair VARCHAR(255) NOT NULL,
  side VARCHAR(20) NOT NULL,
  entry_price DECIMAL(20,8) NOT NULL DEFAULT 0,
  current_price DECIMAL(20,8) NOT NULL DEFAULT 0,
  size DECIMAL(15,2) NOT NULL DEFAULT 0,
  pnl DECIMAL(15,2) NOT NULL DEFAULT 0,
  pnl_percentage DECIMAL(10,4) NOT NULL DEFAULT 0,
  entry_time TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (trader_id) REFERENCES traders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS performance_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trader_id BIGINT UNSIGNED NOT NULL,
  timestamp TIMESTAMP NULL,
  value DECIMAL(20,8) NOT NULL DEFAULT 0,
  daily_return DECIMAL(10,4) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (trader_id) REFERENCES traders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crypto_assets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  symbol VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  network VARCHAR(100) NULL,
  icon_url VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_wallets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  crypto_asset_id BIGINT UNSIGNED NOT NULL,
  balance DECIMAL(30,10) NOT NULL DEFAULT 0,
  available_balance DECIMAL(30,10) NOT NULL DEFAULT 0,
  locked_balance DECIMAL(30,10) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY user_wallet_asset_unique (user_id, crypto_asset_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (crypto_asset_id) REFERENCES crypto_assets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wallet_transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  user_wallet_id BIGINT UNSIGNED NULL,
  type VARCHAR(50) NOT NULL,
  amount DECIMAL(30,10) NOT NULL DEFAULT 0,
  status VARCHAR(50) NOT NULL DEFAULT 'pending',
  tx_hash VARCHAR(255) NULL,
  metadata JSON NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (user_wallet_id) REFERENCES user_wallets(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS deposit_addresses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  crypto_asset_id BIGINT UNSIGNED NOT NULL,
  address VARCHAR(255) NOT NULL,
  label VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (crypto_asset_id) REFERENCES crypto_assets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_security_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0,
  anti_phishing_enabled TINYINT(1) NOT NULL DEFAULT 0,
  anti_phishing_code VARCHAR(32) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kyc_verifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  level VARCHAR(30) NOT NULL DEFAULT 'basic',
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  first_name VARCHAR(255) NOT NULL,
  middle_name VARCHAR(255) NULL,
  last_name VARCHAR(255) NOT NULL,
  date_of_birth DATE NOT NULL,
  nationality VARCHAR(255) NOT NULL,
  country_of_residence VARCHAR(255) NOT NULL,
  address_line1 VARCHAR(255) NOT NULL,
  address_line2 VARCHAR(255) NULL,
  city VARCHAR(255) NOT NULL,
  state_province VARCHAR(255) NULL,
  postal_code VARCHAR(255) NOT NULL,
  id_document_type VARCHAR(50) NOT NULL,
  id_document_front VARCHAR(255) NULL,
  id_document_back VARCHAR(255) NULL,
  proof_of_address VARCHAR(255) NULL,
  selfie_document VARCHAR(255) NULL,
  submitted_at TIMESTAMP NULL,
  reviewed_at TIMESTAMP NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  admin_notes TEXT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staking_plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  crypto_asset_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  apy DECIMAL(8,4) NOT NULL DEFAULT 0,
  duration_days INT NULL,
  min_amount DECIMAL(30,10) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (crypto_asset_id) REFERENCES crypto_assets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_stakings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  staking_plan_id BIGINT UNSIGNED NOT NULL,
  user_wallet_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(30,10) NOT NULL DEFAULT 0,
  status VARCHAR(50) NOT NULL DEFAULT 'active',
  started_at TIMESTAMP NULL,
  ends_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (staking_plan_id) REFERENCES staking_plans(id) ON DELETE CASCADE,
  FOREIGN KEY (user_wallet_id) REFERENCES user_wallets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dca_plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  crypto_asset_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  frequency VARCHAR(30) NOT NULL,
  day_of_week INT NULL,
  day_of_month INT NULL,
  execution_time TIME NOT NULL,
  amount_per_trade DECIMAL(30,10) NOT NULL DEFAULT 0,
  next_execution_at TIMESTAMP NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (crypto_asset_id) REFERENCES crypto_assets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS thematic_baskets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  description TEXT NULL,
  risk_level VARCHAR(30) NULL,
  expected_apy DECIMAL(8,4) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS master_traders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  display_name VARCHAR(255) NOT NULL,
  strategy_name VARCHAR(255) NULL,
  bio TEXT NULL,
  roi_30d DECIMAL(10,4) NOT NULL DEFAULT 0,
  win_rate DECIMAL(7,4) NOT NULL DEFAULT 0,
  copiers_count INT NOT NULL DEFAULT 0,
  is_public TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS master_positions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  master_trader_id BIGINT UNSIGNED NOT NULL,
  pair VARCHAR(255) NOT NULL,
  side VARCHAR(20) NOT NULL,
  entry_price DECIMAL(20,8) NOT NULL DEFAULT 0,
  current_price DECIMAL(20,8) NOT NULL DEFAULT 0,
  size DECIMAL(15,2) NOT NULL DEFAULT 0,
  pnl DECIMAL(15,2) NOT NULL DEFAULT 0,
  opened_at TIMESTAMP NULL,
  closed_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  FOREIGN KEY (master_trader_id) REFERENCES master_traders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS copy_followers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  master_trader_id BIGINT UNSIGNED NOT NULL,
  copy_mode VARCHAR(20) NOT NULL DEFAULT 'smart',
  allocated_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
  fixed_amount_per_trade DECIMAL(15,2) NULL,
  leverage_multiplier INT NOT NULL DEFAULT 1,
  equity_stop_percent DECIMAL(8,4) NULL,
  max_slippage_percent DECIMAL(8,4) NULL,
  max_daily_positions INT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  followed_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY copy_followers_user_trader_unique (user_id, master_trader_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (master_trader_id) REFERENCES master_traders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id BIGINT UNSIGNED NULL,
  action_type VARCHAR(50) NOT NULL,
  action_description TEXT NOT NULL,
  target_type VARCHAR(50) NOT NULL,
  target_id VARCHAR(255) NOT NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NULL,
  FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX audit_logs_admin_index (admin_id),
  INDEX audit_logs_action_index (action_type),
  INDEX audit_logs_created_index (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO crypto_assets (id, symbol, name, network, is_active, created_at, updated_at) VALUES
(1, 'BTC', 'Bitcoin', 'Bitcoin', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
(2, 'ETH', 'Ethereum', 'Ethereum', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
(3, 'USDT', 'Tether', 'TRC20', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP());

INSERT IGNORE INTO market_pairs (id, symbol, name, price, change_24h, volume_24h, market_cap, created_at, updated_at) VALUES
(1, 'BTC/USDT', 'Bitcoin', 65000.00000000, 1.2500, 1200000000.00, 1200000000000.00, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
(2, 'ETH/USDT', 'Ethereum', 3500.00000000, -0.5000, 650000000.00, 420000000000.00, UTC_TIMESTAMP(), UTC_TIMESTAMP());

SET FOREIGN_KEY_CHECKS=1;

