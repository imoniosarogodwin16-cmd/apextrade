# Confirmation Dialog Component - Implementation Guide

## Overview

The Confirmation Dialog Component provides a reusable, accessible modal for confirming destructive actions in the ApexTrade Admin Panel. It replaces the browser's native `confirm()` function with a professional, context-aware dialog that displays appropriate warning messages for different action types.

## Features

- **Reusable Modal Component**: Single modal instance used for all confirmations
- **Multiple Action Types**: Delete, Ban, Suspend, Force-Close, Approve, Reject, and Generic confirmations
- **Context-Aware Messages**: Displays appropriate warnings based on the action type
- **Bootstrap Integration**: Uses Bootstrap 5 modals for consistent styling
- **Form Submission Support**: Helper functions for form submissions and API calls
- **Accessible**: Follows Bootstrap accessibility patterns
- **Global Instance**: `confirmDialog` global instance available on all pages

## Installation

The confirmation component is automatically loaded on all admin pages via the layout template:

```html
<!-- In views/layouts/admin-layout.php -->
<script src="<?php echo asset('js/components/confirmation.js'); ?>"></script>
```

## Usage Patterns

### 1. Delete Action Confirmation

For confirming deletion of resources:

```javascript
confirmDelete({
    title: 'User',                    // Resource type
    itemName: 'john@example.com',     // Optional: specific item identifier
    onConfirm: () => {
        // Handle deletion
        // Typically submit a form or call API
        document.getElementById('deleteForm').submit();
    }
});
```

**HTML Button Example:**
```html
<button type="button" class="btn btn-danger" onclick="confirmDeleteUser(this)">
    <i class="bi bi-trash"></i> Delete User
</button>

<script>
function confirmDeleteUser(button) {
    const userId = button.getAttribute('data-user-id');
    const userName = button.getAttribute('data-user-name');
    
    confirmDelete({
        title: 'User',
        itemName: userName,
        onConfirm: () => {
            // Submit form or call API
            window.location.href = '/admin/api/delete-user.php?id=' + userId;
        }
    });
}
</script>
```

### 2. Ban User Confirmation

For banning a user account:

```javascript
confirmBanOrSuspend({
    action: 'ban',                    // "ban" or "suspend"
    itemName: 'john@example.com',     // Optional
    onConfirm: () => {
        // Handle ban
        document.getElementById('banForm').submit();
    }
});
```

**HTML Button Example:**
```html
<form id="banForm" method="POST" action="user-actions.php">
    <input type="hidden" name="_csrf_token" value="<?php echo Csrf::token(); ?>">
    <input type="hidden" name="action" value="ban">
    <input type="hidden" name="user_id" value="123">
    <input type="hidden" name="reason" value="Violation of terms">
    
    <button type="button" class="btn btn-danger" 
            onclick="confirmBan(<?php echo e($user['id']); ?>, '<?php echo e($user['email']); ?>')">
        <i class="bi bi-ban"></i> Ban User
    </button>
</form>

<script>
function confirmBan(userId, email) {
    confirmBanOrSuspend({
        action: 'ban',
        itemName: email,
        onConfirm: createFormSubmitCallback('banForm')
    });
}
</script>
```

### 3. Suspend User Confirmation

For suspending a user account temporarily:

```javascript
confirmBanOrSuspend({
    action: 'suspend',                // "suspend" instead of "ban"
    itemName: 'john@example.com',     // Optional
    onConfirm: () => {
        // Handle suspension
        document.getElementById('suspendForm').submit();
    }
});
```

### 4. Force-Close Confirmation

For force-closing positions or relationships:

```javascript
confirmForceClose({
    itemType: 'Copy Trading Position',     // Type of item
    itemName: 'Position #456',             // Optional: specific item ID
    onConfirm: () => {
        // Handle force close
        document.getElementById('forceCloseForm').submit();
    }
});
```

**HTML Example:**
```html
<button type="button" class="btn btn-warning" 
        onclick="confirmClosePosition(456)">
    <i class="bi bi-x-circle"></i> Force Close Position
</button>

<script>
function confirmClosePosition(positionId) {
    confirmForceClose({
        itemType: 'Copy Trading Position',
        itemName: '#' + positionId,
        onConfirm: () => {
            apiRequest('/api/v1/admin/copy-trading/positions/' + positionId + '/force-close', 'POST', {
                reason: 'Admin action'
            }).then(() => {
                showToast('Position closed successfully', 'success');
                setTimeout(() => window.location.reload(), 1500);
            });
        }
    });
}
</script>
```

### 5. Approve Action Confirmation

For approving deposits, applications, KYC, etc:

```javascript
confirmApprove({
    itemType: 'Deposit',                           // Type of item
    itemName: 'Deposit #789',                      // Optional
    details: 'Amount: $1000 USD<br>Network: ERC20',  // Optional: additional info
    onConfirm: () => {
        document.getElementById('approveForm').submit();
    }
});
```

**HTML Example:**
```html
<button type="button" class="btn btn-success" 
        onclick="confirmApproveDeposit(<?php echo e($deposit['id']); ?>)">
    <i class="bi bi-check-circle"></i> Approve Deposit
</button>

<script>
function confirmApproveDeposit(depositId) {
    const details = 'Amount: $' + document.getElementById('depositAmount').value + 
                   '<br>Network: ' + document.getElementById('depositNetwork').value;
    
    confirmApprove({
        itemType: 'Deposit',
        itemName: '#' + depositId,
        details: details,
        onConfirm: () => {
            apiRequest('/api/v1/admin/deposits/' + depositId + '/approve', 'POST')
                .then(() => {
                    showToast('Deposit approved successfully', 'success');
                    setTimeout(() => window.location.reload(), 1500);
                });
        }
    });
}
</script>
```

### 6. Reject Action Confirmation

For rejecting applications, KYC, etc:

```javascript
confirmReject({
    itemType: 'KYC Verification',        // Type of item
    itemName: 'KYC #123',                // Optional
    onConfirm: () => {
        document.getElementById('rejectForm').submit();
    }
});
```

**HTML Example:**
```html
<form id="rejectForm" method="POST">
    <textarea name="reason" required placeholder="Rejection reason..."></textarea>
    <button type="button" class="btn btn-danger" 
            onclick="confirmRejectKyc()">
        Reject KYC
    </button>
</form>

<script>
function confirmRejectKyc() {
    confirmReject({
        itemType: 'KYC Verification',
        itemName: 'KYC #123',
        onConfirm: createFormSubmitCallback('rejectForm')
    });
}
</script>
```

### 7. Generic Confirmation

For custom confirmation messages:

```javascript
confirmDialog.confirm({
    title: 'Confirm Email Change',
    message: 'Update email address to john.new@example.com?',
    confirmText: 'Update Email',
    severity: 'info',
    warnings: [
        'The user will receive a verification email at the new address.',
        'The old email address will no longer be associated with this account.'
    ],
    onConfirm: () => {
        // Handle action
    }
});
```

## Helper Functions

### createFormSubmitCallback()

Creates a callback that submits a form:

```javascript
const callback = createFormSubmitCallback('myFormId');
confirmDelete({
    title: 'User',
    onConfirm: callback
});
```

### createApiCallCallback()

Creates a callback that makes an API request:

```javascript
const callback = createApiCallCallback('/api/v1/admin/deposits/123/approve', 'POST');
confirmApprove({
    itemType: 'Deposit',
    onConfirm: callback
});
```

## Advanced Usage

### Custom Warnings

Add custom warning messages to any confirmation:

```javascript
confirmDelete({
    title: 'Trader Account',
    warnings: [
        'All copy trading positions will be closed.',
        'Active investments will be liquidated.',
        'User data will be retained for 90 days for compliance.'
    ],
    onConfirm: () => { /* ... */ }
});
```

### Custom Severity Levels

Set different header colors based on action severity:

- `'success'` - Green (for approvals)
- `'warning'` - Yellow (for suspensions, force-closes)
- `'danger'` - Red (for bans, deletions, rejections)
- `'info'` - Blue (for informational)

```javascript
confirmDialog.confirm({
    title: 'Archive Report',
    severity: 'info',  // Blue header
    onConfirm: () => { /* ... */ }
});
```

## Implementation Checklist

When adding confirmation dialogs to a page, ensure:

- [ ] Include the confirmation component script (automatically loaded)
- [ ] Use appropriate action type (delete, ban, approve, etc)
- [ ] Provide meaningful item names for context
- [ ] Include CSRF tokens in forms
- [ ] Handle both success and error cases
- [ ] Show toast notifications for feedback
- [ ] Test the confirmation flow end-to-end

## Common Patterns

### Delete with Form

```html
<form id="deleteForm" method="POST" action="delete-handler.php">
    <input type="hidden" name="_csrf_token" value="<?php echo Csrf::token(); ?>">
    <input type="hidden" name="id" value="<?php echo e($item['id']); ?>">
    
    <button type="button" class="btn btn-danger" 
            onclick="confirmDeleteItem()">
        Delete
    </button>
</form>

<script>
function confirmDeleteItem() {
    confirmDelete({
        title: 'Item',
        onConfirm: createFormSubmitCallback('deleteForm')
    });
}
</script>
```

### Approve with API Call

```html
<button type="button" class="btn btn-success" 
        onclick="confirmApprovalAction()">
    Approve
</button>

<script>
function confirmApprovalAction() {
    confirmApprove({
        itemType: 'Application',
        onConfirm: () => {
            apiRequest('/api/v1/admin/applications/123/approve', 'POST')
                .then(() => {
                    showToast('Application approved', 'success');
                    setTimeout(() => window.location.reload(), 1500);
                });
        }
    });
}
</script>
```

### Batch Actions with Confirmation

```html
<button type="button" class="btn btn-warning" 
        onclick="confirmBatchAction()">
    Suspend Selected Users
</button>

<script>
function confirmBatchAction() {
    const selected = document.querySelectorAll('input[name="user_ids"]:checked');
    const count = selected.length;
    
    confirmBanOrSuspend({
        action: 'suspend',
        itemName: `${count} users`,
        onConfirm: () => {
            document.getElementById('batchSuspendForm').submit();
        }
    });
}
</script>
```

## Styling and Customization

The confirmation modal uses Bootstrap 5 classes and inherits admin panel styling. Customize via:

1. **admin.css** - Override modal header/footer colors
2. **Bootstrap variables** - Modify via CSS custom properties

Example custom styling:

```css
/* admin.css */
#confirmationModal .modal-header {
    font-weight: 600;
    border-bottom: 2px solid;
}

#confirmationModal .modal-body {
    padding: 1.5rem;
}

#confirmationModal .alert {
    border-left: 4px solid;
    margin-bottom: 1.5rem;
}
```

## Accessibility

The confirmation dialog includes:

- ARIA labels and roles
- Keyboard navigation (ESC to cancel)
- Focus management
- Screen reader support
- Static backdrop for important confirmations

## Browser Support

- Chrome/Edge 90+
- Firefox 88+
- Safari 14+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Troubleshooting

### Modal not appearing

- Ensure confirmation.js is loaded before using
- Check browser console for errors
- Verify Bootstrap is loaded

### Form not submitting

- Check form ID matches exactly
- Verify CSRF token is present
- Check for JavaScript errors in console

### Callback not executing

- Ensure onConfirm callback is properly defined
- Test with console.log() inside callback
- Check for scope issues with `this` binding

## Related Files

- **Component**: `/public/assets/js/components/confirmation.js`
- **Functions**: `/public/assets/js/admin.js` (confirmDelete, confirmBanOrSuspend, etc)
- **Layout**: `/views/layouts/admin-layout.php` (includes confirmation.js)
- **CSS**: `/public/assets/css/admin.css` (modal styling)

## Examples in Codebase

Look for existing implementations in:

- `/public/admin/user-detail.php` - Suspend/Ban buttons
- `/public/admin/deposits.php` - Approve/Reject deposits
- `/public/admin/kyc.php` - KYC approval
- Any page with delete/ban/suspend actions

## Summary

The Confirmation Dialog Component provides a professional, user-friendly way to confirm destructive actions. By using the predefined action types and providing appropriate context, you ensure users are fully informed before irreversible actions occur.
