# Balance Adjustment Implementation (Task 4.1)

## Overview
This document describes the implementation of the balance adjustment feature for the ApexTrade Admin Panel.

## Requirements Met (Requirement 8.1, 8.3)

### 1. Balance Adjustments Card on user-detail.php
✅ **Location:** `/admin/user-detail.php` (line ~330)
- Added a new "Balance Adjustments" card after the Trades section
- Card header displays "Balance Adjustments" with icon
- Contains an "Adjust Balance" button that opens the modal

### 2. Modal Form
✅ **Location:** `/admin/user-detail.php` (line ~449)
- Bootstrap 5 modal with ID `balanceAdjustmentModal`
- Contains three required fields:

#### 2.1 Cryptocurrency Dropdown
- Field ID: `balanceAdjCrypto`
- Options included: BTC, ETH, USDT, USDC, BNB, XRP, SOL, ADA
- Required field (marked with *)
- Helper text explains the purpose

#### 2.2 Amount Input
- Field ID: `balanceAdjAmount`
- Type: number with step="0.00000001" for crypto precision
- Supports both positive (credit) and negative (debit) amounts
- Input group shows +/- indicator
- Helper text explains usage

#### 2.3 Reason Textarea
- Field ID: `balanceAdjReason`
- Required field (marked with *)
- 4 rows with placeholder text
- Helper text explains it's mandatory and logged

### 3. API Client Method
✅ **Location:** `/src/Services/AdminApiClient.php` (line ~353)
```php
public function adjustUserBalance(int $userId, string $cryptocurrency, float $amount, string $reason): ?array
```
- Accepts userId, cryptocurrency, amount, and reason
- Makes POST request to `/admin/users/{$userId}/adjust-balance`
- Returns API response

### 4. Confirmation Dialog
✅ **Location:** `/admin/user-detail.php` (function `confirmBalanceAdjustment`)
- Browser's native `confirm()` dialog shows before submission
- Displays the action (credit/debit), amount, and cryptocurrency
- Shows the reason to the user
- Only submits if user confirms

### 5. Success Toast Notification
✅ **Location:** `/admin/user-detail.php` (function `showToast`)
- After successful adjustment, shows success message
- Uses Bootstrap toast component
- Positioned at top-right of screen
- Auto-dismisses after display
- Supports multiple toast types (success, danger, info, warning)

## Implementation Details

### File Changes

#### 1. public/admin/user-detail.php
- Added Balance Adjustments card section (line ~330)
- Added Balance Adjustment Modal (line ~449)
- Added JavaScript functions:
  - `confirmBalanceAdjustment()`: Shows confirmation dialog
  - `submitBalanceAdjustment()`: Submits adjustment via API
  - `showToast()`: Displays notification
  - `createToastContainer()`: Creates toast container if needed

#### 2. src/Services/AdminApiClient.php
- Added `adjustUserBalance()` method (line ~361)
- Follows existing pattern for other API methods
- Includes proper error handling

### JavaScript Functionality

#### Form Validation
- All fields are required
- Amount must be a valid number
- Cryptocurrency must be selected
- Reason must be non-empty

#### Error Handling
- API errors are caught and displayed in toast
- Network errors are handled gracefully
- User receives clear error messages

#### Page Reload
- After successful adjustment, page reloads after 1.5 seconds
- This ensures user sees updated balance

## User Flow

1. Admin clicks "Adjust Balance" button in the Balance Adjustments card
2. Modal opens with form fields
3. Admin selects cryptocurrency from dropdown
4. Admin enters adjustment amount (positive or negative)
5. Admin enters mandatory reason for the adjustment
6. Admin clicks "Adjust Balance" button
7. Confirmation dialog appears showing the action details
8. If confirmed:
   - Spinner shows on button
   - Request sent to API
   - Success toast displayed
   - Page reloads to show updated balance
9. If cancelled:
   - Modal remains open
   - User can modify form or close modal

## CSRF Protection

The modal form includes CSRF token protection:
```php
<?php echo csrf_field(); ?>
```

The JavaScript includes the CSRF token in the request:
```javascript
'X-CSRF-Token': document.querySelector('input[name="<?php echo csrf_token_name(); ?>"]')?.value || ''
```

## Bootstrap 5 Integration

All elements use Bootstrap 5 classes:
- Modal: `.modal.fade`
- Card: `.card`, `.card-header`, `.card-body`
- Buttons: `.btn`, `.btn-primary`, `.btn-secondary`, `.btn-info`
- Form controls: `.form-label`, `.form-select`, `.form-control`
- Toast: `.toast`, `.toast-container`
- Badges: `.text-danger` for required fields

## Testing

### Manual Test Steps

1. **Navigate to user detail page**
   - Go to `/admin/user-detail.php?id=1`
   - Should load user information

2. **Test modal opens**
   - Click "Adjust Balance" button
   - Modal should appear with all fields visible

3. **Test form validation**
   - Try submitting without filling fields
   - Should show validation errors
   - Submit should be disabled if fields are empty

4. **Test positive adjustment**
   - Select BTC
   - Enter amount: 1.5
   - Enter reason: "Testing"
   - Click "Adjust Balance"
   - Confirmation dialog should show credit action
   - Confirm and observe success toast and page reload

5. **Test negative adjustment**
   - Click "Adjust Balance" again
   - Select ETH
   - Enter amount: -0.5
   - Enter reason: "Testing debit"
   - Click "Adjust Balance"
   - Confirmation dialog should show debit action
   - Confirm and observe success

6. **Test cancellation**
   - Click "Adjust Balance" again
   - Fill in form
   - Click Cancel button
   - Modal should close without submitting
   - Modal should reopen with empty form next time

7. **Test error handling**
   - Intercept network request (using browser dev tools)
   - Simulate API error
   - Should display error toast

## Requirements Coverage

| Requirement | Status | Implementation |
|------------|--------|-----------------|
| 8.1: Balance adjustment requires mandatory reason | ✅ | Textarea marked required |
| 8.3: Confirmation dialog before submission | ✅ | JavaScript confirm() dialog |
| Create card on user-detail.php | ✅ | Balance Adjustments card added |
| Add button to open modal | ✅ | "Adjust Balance" button in card header |
| Cryptocurrency dropdown | ✅ | 8 cryptocurrencies listed |
| Amount input (positive/negative) | ✅ | Number input with +/- helper |
| Mandatory reason textarea | ✅ | Required field with validation |
| API method: adjustUserBalance | ✅ | Added to AdminApiClient |
| Success toast notification | ✅ | showToast() function implemented |

## Future Enhancements

- Add balance adjustment history display (Task 4.2)
- Add pagination for adjustment history if needed
- Add filtering/sorting for history records
- Add more detailed audit information display
- Add batch adjustment capability for multiple users

## Related Documentation

- Requirements: 8.1, 8.3 (Manual Balance Adjustments)
- Design Document: Section 3.x API Integration
- Task: 4.1 Add balance adjustment section to user detail page
- Task 4.2: Display balance adjustment history (separate implementation)
