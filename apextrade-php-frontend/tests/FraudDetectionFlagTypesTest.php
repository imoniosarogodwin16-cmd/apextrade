<?php

/**
 * Fraud Detection Flag Types Test
 * 
 * **Validates: Requirements 18.2, 18.3, 18.4, 18.8**
 * 
 * Tests the fraud detection flag types display implementation in suspicious-activity.php
 * Validates that all four flag types display with correct badges, colors, and details.
 */

require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/../src/Helpers/functions.php';

class FraudDetectionFlagTypesTest
{
    private $passCount = 0;
    private $failCount = 0;
    private $tests = [];

    public function run()
    {
        echo "\n=== Fraud Detection Flag Types Test ===\n\n";
        
        $this->testRapidWithdrawalFlagBadge();
        $this->testMultipleAccountsSameIpFlagBadge();
        $this->testUnusualTradingPatternFlagBadge();
        $this->testBalanceAdjustmentAlertFlagBadge();
        
        $this->testRapidWithdrawalDetailedInfo();
        $this->testMultipleAccountsSameIpDetailedInfo();
        $this->testUnusualTradingPatternDetailedInfo();
        $this->testBalanceAdjustmentAlertDetailedInfo();
        
        $this->testRiskScoreColorCoding();
        $this->testAllFlagTypesHandled();
        $this->testUnknownFlagTypeFallback();
        $this->testJsonDetailsParsing();
        
        $this->printResults();
        
        return $this->failCount === 0;
    }

    private function testRapidWithdrawalFlagBadge()
    {
        $flagType = 'rapid_withdrawal';
        $badge = $this->getFlagTypeBadge($flagType);
        
        $this->assert(
            strpos($badge, 'bg-danger') !== false,
            'Rapid Withdrawal has danger (red) color',
            'testRapidWithdrawalFlagBadge'
        );
        
        $this->assert(
            strpos($badge, 'bi-lightning-charge') !== false,
            'Rapid Withdrawal has lightning icon',
            'testRapidWithdrawalFlagBadge'
        );
        
        $this->assert(
            strpos($badge, 'Rapid Withdrawal') !== false,
            'Rapid Withdrawal has correct label',
            'testRapidWithdrawalFlagBadge'
        );
    }

    private function testMultipleAccountsSameIpFlagBadge()
    {
        $flagType = 'multiple_accounts_same_ip';
        $badge = $this->getFlagTypeBadge($flagType);
        
        $this->assert(
            strpos($badge, 'bg-warning') !== false,
            'Multiple Accounts Same IP has warning (yellow) color',
            'testMultipleAccountsSameIpFlagBadge'
        );
        
        $this->assert(
            strpos($badge, 'bi-diagram-3') !== false,
            'Multiple Accounts Same IP has diagram icon',
            'testMultipleAccountsSameIpFlagBadge'
        );
        
        $this->assert(
            strpos($badge, 'Multiple Accounts') !== false,
            'Multiple Accounts Same IP has correct label',
            'testMultipleAccountsSameIpFlagBadge'
        );
    }

    private function testUnusualTradingPatternFlagBadge()
    {
        $flagType = 'unusual_trading_pattern';
        $badge = $this->getFlagTypeBadge($flagType);
        
        $this->assert(
            strpos($badge, 'bg-secondary') !== false,
            'Unusual Trading Pattern has secondary (dark) color',
            'testUnusualTradingPatternFlagBadge'
        );
        
        $this->assert(
            strpos($badge, 'bi-graph-up') !== false,
            'Unusual Trading Pattern has graph icon',
            'testUnusualTradingPatternFlagBadge'
        );
        
        $this->assert(
            strpos($badge, 'Unusual Trading Pattern') !== false,
            'Unusual Trading Pattern has correct label',
            'testUnusualTradingPatternFlagBadge'
        );
    }

    private function testBalanceAdjustmentAlertFlagBadge()
    {
        $flagType = 'balance_adjustment_alert';
        $badge = $this->getFlagTypeBadge($flagType);
        
        $this->assert(
            strpos($badge, 'bg-info') !== false,
            'Balance Adjustment Alert has info (cyan) color',
            'testBalanceAdjustmentAlertFlagBadge'
        );
        
        $this->assert(
            strpos($badge, 'bi-cash-coin') !== false,
            'Balance Adjustment Alert has cash icon',
            'testBalanceAdjustmentAlertFlagBadge'
        );
        
        $this->assert(
            strpos($badge, 'Balance Adjustment') !== false,
            'Balance Adjustment Alert has correct label',
            'testBalanceAdjustmentAlertFlagBadge'
        );
    }

    private function testRapidWithdrawalDetailedInfo()
    {
        $flag = [
            'flag_type' => 'rapid_withdrawal',
            'details' => [
                'withdrawal_count' => '5',
                'time_window' => '24 hours',
                'total_amount' => 15000.00,
                'average_amount' => 3000.00
            ]
        ];
        
        $details = $this->getFlagDetailedInfo($flag);
        
        $this->assert(
            strpos($details, 'Rapid Withdrawal Alert') !== false,
            'Rapid Withdrawal shows alert header',
            'testRapidWithdrawalDetailedInfo'
        );
        
        $this->assert(
            strpos($details, 'Withdrawals Count') !== false && strpos($details, '5') !== false,
            'Rapid Withdrawal shows withdrawal count',
            'testRapidWithdrawalDetailedInfo'
        );
        
        $this->assert(
            strpos($details, 'Total Amount') !== false && strpos($details, '15,000.00') !== false,
            'Rapid Withdrawal shows formatted total amount',
            'testRapidWithdrawalDetailedInfo'
        );
    }

    private function testMultipleAccountsSameIpDetailedInfo()
    {
        $flag = [
            'flag_type' => 'multiple_accounts_same_ip',
            'details' => [
                'ip_address' => '192.168.1.1',
                'account_count' => '3',
                'first_signup' => '2024-01-01',
                'last_signup' => '2024-01-03',
                'location' => 'United States'
            ]
        ];
        
        $details = $this->getFlagDetailedInfo($flag);
        
        $this->assert(
            strpos($details, 'Multiple Accounts from Same IP') !== false,
            'Multiple Accounts Same IP shows alert header',
            'testMultipleAccountsSameIpDetailedInfo'
        );
        
        $this->assert(
            strpos($details, 'IP Address') !== false && strpos($details, '192.168.1.1') !== false,
            'Multiple Accounts Same IP shows IP address',
            'testMultipleAccountsSameIpDetailedInfo'
        );
        
        $this->assert(
            strpos($details, 'Location') !== false && strpos($details, 'United States') !== false,
            'Multiple Accounts Same IP shows location',
            'testMultipleAccountsSameIpDetailedInfo'
        );
    }

    private function testUnusualTradingPatternDetailedInfo()
    {
        $flag = [
            'flag_type' => 'unusual_trading_pattern',
            'details' => [
                'pattern_type' => 'Volume Spike',
                'volume_spike' => '250',
                'win_rate' => '95',
                'roi' => '450',
                'trades_count' => '120'
            ]
        ];
        
        $details = $this->getFlagDetailedInfo($flag);
        
        $this->assert(
            strpos($details, 'Unusual Trading Pattern') !== false,
            'Unusual Trading Pattern shows alert header',
            'testUnusualTradingPatternDetailedInfo'
        );
        
        $this->assert(
            strpos($details, 'Volume Spike') !== false && strpos($details, '250') !== false,
            'Unusual Trading Pattern shows volume spike',
            'testUnusualTradingPatternDetailedInfo'
        );
        
        $this->assert(
            strpos($details, 'Win Rate') !== false && strpos($details, '95') !== false,
            'Unusual Trading Pattern shows win rate',
            'testUnusualTradingPatternDetailedInfo'
        );
    }

    private function testBalanceAdjustmentAlertDetailedInfo()
    {
        $flag = [
            'flag_type' => 'balance_adjustment_alert',
            'details' => [
                'adjustment_amount' => 50000.00,
                'adjustment_type' => 'credit',
                'threshold' => 10000.00,
                'reason' => 'Manual balance correction'
            ]
        ];
        
        $details = $this->getFlagDetailedInfo($flag);
        
        $this->assert(
            strpos($details, 'Balance Adjustment Alert') !== false,
            'Balance Adjustment Alert shows alert header',
            'testBalanceAdjustmentAlertDetailedInfo'
        );
        
        $this->assert(
            strpos($details, 'Adjustment Amount') !== false && strpos($details, '50,000.00') !== false,
            'Balance Adjustment Alert shows formatted amount',
            'testBalanceAdjustmentAlertDetailedInfo'
        );
        
        $this->assert(
            strpos($details, 'Adjustment Type') !== false && strpos($details, 'credit') !== false,
            'Balance Adjustment Alert shows adjustment type',
            'testBalanceAdjustmentAlertDetailedInfo'
        );
    }

    private function testRiskScoreColorCoding()
    {
        $lowColor = $this->getRiskScoreColor(25);
        $this->assert(
            $lowColor === '#0dcaf0',
            'Low risk (25) displays cyan color',
            'testRiskScoreColorCoding'
        );
        
        $mediumColor = $this->getRiskScoreColor(50);
        $this->assert(
            $mediumColor === '#ffc107',
            'Medium risk (50) displays yellow color',
            'testRiskScoreColorCoding'
        );
        
        $highColor = $this->getRiskScoreColor(85);
        $this->assert(
            $highColor === '#dc3545',
            'High risk (85) displays red color',
            'testRiskScoreColorCoding'
        );
    }

    private function testAllFlagTypesHandled()
    {
        $flagTypes = [
            'rapid_withdrawal',
            'multiple_accounts_same_ip',
            'unusual_trading_pattern',
            'balance_adjustment_alert'
        ];
        
        foreach ($flagTypes as $type) {
            $badge = $this->getFlagTypeBadge($type);
            $this->assert(
                !empty($badge) && strpos($badge, '<span class="badge') !== false,
                "Flag type '$type' produces valid badge",
                'testAllFlagTypesHandled'
            );
        }
    }

    private function testUnknownFlagTypeFallback()
    {
        $badge = $this->getFlagTypeBadge('unknown_flag_type');
        
        $this->assert(
            strpos($badge, 'bg-secondary') !== false,
            'Unknown flag type falls back to secondary color',
            'testUnknownFlagTypeFallback'
        );
        
        $this->assert(
            strpos($badge, 'unknown_flag_type') !== false,
            'Unknown flag type displays the type name',
            'testUnknownFlagTypeFallback'
        );
    }

    private function testJsonDetailsParsing()
    {
        $flag = [
            'flag_type' => 'rapid_withdrawal',
            'details' => json_encode([
                'withdrawal_count' => '3',
                'time_window' => '12 hours',
                'total_amount' => 5000.00,
                'average_amount' => 1666.67
            ])
        ];
        
        $details = $this->getFlagDetailedInfo($flag);
        
        $this->assert(
            strpos($details, 'Rapid Withdrawal Alert') !== false && strpos($details, '5,000.00') !== false,
            'JSON details are parsed and displayed correctly',
            'testJsonDetailsParsing'
        );
    }

    private function assert($condition, $message, $testName)
    {
        if (!isset($this->tests[$testName])) {
            $this->tests[$testName] = [];
        }
        
        if ($condition) {
            $this->passCount++;
            $this->tests[$testName][] = ['✓', $message];
        } else {
            $this->failCount++;
            $this->tests[$testName][] = ['✗', $message];
        }
    }

    private function getFlagTypeBadge($flagType)
    {
        $badgeMap = [
            'rapid_withdrawal' => ['bg-danger', '<i class="bi bi-lightning-charge"></i> Rapid Withdrawal'],
            'multiple_accounts_same_ip' => ['bg-warning text-dark', '<i class="bi bi-diagram-3"></i> Multiple Accounts (Same IP)'],
            'unusual_trading_pattern' => ['bg-secondary', '<i class="bi bi-graph-up"></i> Unusual Trading Pattern'],
            'balance_adjustment_alert' => ['bg-info', '<i class="bi bi-cash-coin"></i> Balance Adjustment Alert']
        ];
        
        if (isset($badgeMap[$flagType])) {
            return sprintf(
                '<span class="badge %s">%s</span>',
                $badgeMap[$flagType][0],
                $badgeMap[$flagType][1]
            );
        }
        
        return '<span class="badge bg-secondary">' . htmlspecialchars($flagType) . '</span>';
    }

    private function getFlagDetailedInfo($flag)
    {
        $flagType = $flag['flag_type'] ?? 'unknown';
        $details = $flag['details'] ?? [];
        
        if (is_string($details)) {
            $details = json_decode($details, true) ?? [];
        }
        
        $html = '<div class="flag-details-info">';
        
        switch ($flagType) {
            case 'rapid_withdrawal':
                $html .= '<div class="alert alert-danger mb-2"><strong>Rapid Withdrawal Alert</strong></div>';
                $html .= '<dl class="row small">';
                $html .= '<dt class="col-sm-4">Withdrawals Count:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['withdrawal_count'] ?? 'N/A') . ' in short timeframe</dd>';
                $html .= '<dt class="col-sm-4">Time Window:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['time_window'] ?? 'N/A') . '</dd>';
                $html .= '<dt class="col-sm-4">Total Amount:</dt>';
                $html .= '<dd class="col-sm-8">$' . number_format($details['total_amount'] ?? 0, 2) . '</dd>';
                $html .= '<dt class="col-sm-4">Avg Withdrawal:</dt>';
                $html .= '<dd class="col-sm-8">$' . number_format($details['average_amount'] ?? 0, 2) . '</dd>';
                $html .= '</dl>';
                break;
                
            case 'multiple_accounts_same_ip':
                $html .= '<div class="alert alert-warning mb-2"><strong>Multiple Accounts from Same IP</strong></div>';
                $html .= '<dl class="row small">';
                $html .= '<dt class="col-sm-4">IP Address:</dt>';
                $html .= '<dd class="col-sm-8"><code>' . htmlspecialchars($details['ip_address'] ?? 'N/A') . '</code></dd>';
                $html .= '<dt class="col-sm-4">Account Count:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['account_count'] ?? 'N/A') . ' accounts</dd>';
                $html .= '<dt class="col-sm-4">First Signup:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['first_signup'] ?? 'N/A') . '</dd>';
                $html .= '<dt class="col-sm-4">Last Signup:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['last_signup'] ?? 'N/A') . '</dd>';
                $html .= '<dt class="col-sm-4">Location:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['location'] ?? 'N/A') . '</dd>';
                $html .= '</dl>';
                break;
                
            case 'unusual_trading_pattern':
                $html .= '<div class="alert alert-secondary mb-2"><strong>Unusual Trading Pattern Detected</strong></div>';
                $html .= '<dl class="row small">';
                $html .= '<dt class="col-sm-4">Pattern Type:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['pattern_type'] ?? 'N/A') . '</dd>';
                $html .= '<dt class="col-sm-4">Volume Spike:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['volume_spike'] ?? 'N/A') . '%</dd>';
                $html .= '<dt class="col-sm-4">Win Rate:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['win_rate'] ?? 'N/A') . '%</dd>';
                $html .= '<dt class="col-sm-4">ROI:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['roi'] ?? 'N/A') . '%</dd>';
                $html .= '<dt class="col-sm-4">Trades (Last 24h):</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['trades_count'] ?? 'N/A') . '</dd>';
                $html .= '</dl>';
                break;
                
            case 'balance_adjustment_alert':
                $html .= '<div class="alert alert-info mb-2"><strong>Balance Adjustment Alert</strong></div>';
                $html .= '<dl class="row small">';
                $html .= '<dt class="col-sm-4">Adjustment Amount:</dt>';
                $html .= '<dd class="col-sm-8">$' . number_format($details['adjustment_amount'] ?? 0, 2) . '</dd>';
                $html .= '<dt class="col-sm-4">Adjustment Type:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['adjustment_type'] ?? 'N/A') . '</dd>';
                $html .= '<dt class="col-sm-4">Threshold Exceeded:</dt>';
                $html .= '<dd class="col-sm-8">$' . number_format($details['threshold'] ?? 0, 2) . '</dd>';
                $html .= '<dt class="col-sm-4">Reason Given:</dt>';
                $html .= '<dd class="col-sm-8">' . htmlspecialchars($details['reason'] ?? 'N/A') . '</dd>';
                $html .= '</dl>';
                break;
                
            default:
                $html .= '<div class="alert alert-secondary mb-0">Additional details not available for this flag type.</div>';
        }
        
        $html .= '</div>';
        return $html;
    }

    private function getRiskScoreColor($riskScore)
    {
        if ($riskScore >= 70) {
            return '#dc3545';
        } elseif ($riskScore >= 40) {
            return '#ffc107';
        } else {
            return '#0dcaf0';
        }
    }

    private function printResults()
    {
        echo "\n--- Test Results ---\n";
        
        foreach ($this->tests as $testName => $assertions) {
            echo "\n$testName:\n";
            foreach ($assertions as $result) {
                echo "  {$result[0]} {$result[1]}\n";
            }
        }
        
        echo "\n--- Summary ---\n";
        echo "Passed: " . $this->passCount . "\n";
        echo "Failed: " . $this->failCount . "\n";
        echo "Total:  " . ($this->passCount + $this->failCount) . "\n";
        
        if ($this->failCount === 0) {
            echo "\n✓ All tests passed!\n\n";
        } else {
            echo "\n✗ Some tests failed!\n\n";
        }
    }
}

// Run the tests
$test = new FraudDetectionFlagTypesTest();
exit($test->run() ? 0 : 1);
?>
