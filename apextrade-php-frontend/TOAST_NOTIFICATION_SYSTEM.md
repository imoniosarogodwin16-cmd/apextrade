# Toast Notification System - ApexTrade Admin Panel

## Overview

The ApexTrade Admin Panel now features a global toast notification system that provides user-friendly feedback for all actions. This system replaces browser `alert()` dialogs with elegant, non-blocking toast notifications that automatically dismiss.

## Implementation Summary

### Location
- **Main Script**: `/public/assets/js/admin.js`
- **Styles**: `/public/assets/css/admin.css`
- **HTML Markup**: `/views/layouts/admin-layout.php` (line 234)
- **Bootstrap Requirement**: Bootstrap 5.3.0+ (Icons included)

### Key Features

1. **Global Toast Container**: Fixed position in top-right corner
2. **Auto-dismissing**: Toasts automatically hide after 5 seconds (configurable)
3. **Type Support**: success, error, warning, info, danger, primary, secondary
4. **Icons**: Visual icons based on toast type
5. **Manual Dismiss**: Users can click the X button to dismiss manually
6. **Accessibility**: ARIA labels and semantic HTML
7. **Responsive**: Works on all screen sizes
8. **Non-blocking**: Doesn't interfere with page interactions

## HTML Markup

The toast container is automatically included in the admin layout:

```html
<!-- Toast Container for notifications -->
<div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;"></div>
```

This container is placed in `/views/layouts/admin-layout.php` and is available on all admin pages.

## JavaScript Function Reference

### showToast(message, type, duration)

Display a toast notification with the specified message and type.

**Parameters:**
- `message` (string, required): The notification message to display
- `type` (string, optional): Toast type - 'success', 'error', 'warning', 'info', 'danger', 'primary', 'secondary' (default: 'success')
- `duration` (number, optional): Auto-hide duration in milliseconds. 0 = no auto-hide (default: 5000)

**Returns:** void

**Examples:**

```javascript
// Success notification
showToast('User updated successfully', 'success', 5000);

// Error notification
showToast('Failed to save changes', 'error', 5000);

// Warning notification
showToast('Please fill in all required fields', 'warning', 5000);

// Info notification
showToast('No pending actions to review', 'info', 5000);

// Manual dismiss only (no auto-hide)
showToast('Important: Please review this action', 'warning', 0);

// Short duration
showToast('Copied to clipboard', 'success', 2000);
```

## Toast Types and Colors

| Type | Bootstrap Class | Color | Icon | Use Case |
|------|-----------------|-------|------|----------|
| success | bg-success | Green | ✓ Check Circle | Operation completed successfully |
| error/danger | bg-danger | Red | ⚠ Exclamation Circle | Operation failed |
| warning | bg-warning | Yellow | △ Exclamation Triangle | User attention needed |
| info | bg-info | Cyan | ⓘ Info Circle | Informational message |
| primary | bg-primary | Blue | ⓘ Info Circle | Secondary information |
| secondary | bg-secondary | Gray | - | Neutral message |

## Migration from Browser Alerts

### Before (Old Way - Browser Alert)
```javascript
if (!formData.valid) {
    alert('Please fill in all fields');
    return;
}
```

### After (New Way - Toast Notification)
```javascript
if (!formData.valid) {
    showToast('Please fill in all fields', 'warning');
    return;
}
```

## Updated Pages

The following admin pages have been updated to use toasts instead of browser alerts:

1. **user-detail.php** - Balance adjustment validation
2. **email-template-edit.php** - Form validation (subject and body)
3. **support-ticket-detail.php** - Ticket operations (updated function references)
4. **copy-trading-positions.php** - Force close validation and results

## Best Practices

### 1. Use Appropriate Types

```javascript
// ✓ Good - Clear visual feedback
showToast('Deposit approved successfully', 'success');
showToast('Failed to reject KYC submission', 'error');
showToast('This action cannot be undone', 'warning');

// ✗ Bad - Confusing color/message mismatch
showToast('Error processing request', 'success');
```

### 2. Keep Messages Concise

```javascript
// ✓ Good - Clear and direct
showToast('User banned successfully', 'success');

// ✗ Bad - Too verbose
showToast('The user has been successfully processed and marked as banned in the system database', 'success');
```

### 3. Use Action-Oriented Language

```javascript
// ✓ Good - Shows what happened
showToast('Position force closed successfully', 'success');

// ✗ Bad - Vague feedback
showToast('Done', 'success');
```

### 4. Handle Validation Errors Consistently

```javascript
// Always use 'warning' for validation errors
if (!email) {
    showToast('Please enter an email address', 'warning');
    return;
}

if (amount <= 0) {
    showToast('Amount must be greater than zero', 'warning');
    return;
}
```

### 5. Duration Guidelines

```javascript
// Quick confirmations (2-3 seconds)
showToast('Copied to clipboard', 'success', 2000);
showToast('Settings saved', 'success', 3000);

// Standard messages (5 seconds - default)
showToast('Operation completed', 'success'); // Uses default 5000ms

// Important warnings (no auto-hide)
showToast('Data loss warning - confirm to proceed', 'warning', 0);
```

## Integration Examples

### AJAX Request Success Handler

```javascript
fetch('/api/v1/admin/users/123/update', {
    method: 'POST',
    body: JSON.stringify(userData)
})
.then(response => response.json())
.then(data => {
    if (data.success) {
        showToast('User updated successfully', 'success');
        // Refresh page or update UI
    } else {
        showToast(data.error || 'Failed to update user', 'error');
    }
})
.catch(error => {
    showToast('An error occurred: ' + error.message, 'error');
});
```

### Form Submission

```javascript
document.getElementById('myForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    try {
        const response = await fetch(this.action, {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (response.ok) {
            showToast(result.message || 'Operation completed successfully', 'success');
            // Reset form or redirect
        } else {
            showToast(result.error || 'Operation failed', 'error');
        }
    } catch (error) {
        showToast('Error: ' + error.message, 'error');
    }
});
```

### Modal Confirmation

```javascript
confirmDialog.confirm({
    title: 'Delete User',
    message: 'Are you sure you want to delete this user?',
    onConfirm: async function() {
        try {
            const response = await apiRequest('/api/v1/admin/users/123', 'DELETE');
            if (response) {
                showToast('User deleted successfully', 'success');
                location.reload();
            }
        } catch (error) {
            showToast('Failed to delete user', 'error');
        }
    }
});
```

## Global Functions

### escapeHtml(text)

Safely escapes HTML entities in text for safe display in toast messages.

```javascript
showToast(escapeHtml('<script>alert("xss")</script>'), 'warning');
// Displays: <script>alert("xss")</script> (safely escaped)
```

## Styling and Customization

### CSS Classes Used

- `.toast` - Bootstrap toast component
- `.align-items-center` - Vertical centering
- `.text-white` - White text
- `.border-0` - No border
- `.bg-success` - Green background
- `.bg-danger` - Red background
- `.bg-warning` - Yellow background
- `.bg-info` - Cyan background
- `.btn-close-white` - White close button
- `.toast-container` - Container for toasts
- `.position-fixed` - Fixed positioning
- `.top-0` - Top alignment
- `.end-0` - Right alignment
- `.p-3` - Padding

### Custom Styling

To customize toast appearance, edit `/public/assets/css/admin.css`:

```css
/* Toast Container */
.toast-container {
    z-index: 9999;
}

.toast {
    border: none;
    border-radius: 0.375rem;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from {
        transform: translateX(400px);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}
```

## Fallback Behavior

If the toast container is not found, a console warning is logged:

```javascript
console.warn('Toast container not found, logging message:', message);
```

This ensures the application continues to function even if the toast container is missing.

## Browser Compatibility

The toast system works in all modern browsers that support:
- ES6 JavaScript
- Fetch API
- Bootstrap 5
- CSS Flexbox

Tested and working on:
- Chrome/Edge 90+
- Firefox 88+
- Safari 14+

## Accessibility

The toast system follows WCAG 2.1 guidelines:

- **ARIA Live Region**: Announces to screen readers when notifications appear
- **Semantic HTML**: Uses proper button elements for close action
- **Keyboard Navigation**: Close button is keyboard accessible
- **Color Contrast**: Text meets WCAG AA standards
- **Focus Management**: Proper focus states for accessibility

## Common Issues and Solutions

### Toast Not Appearing

**Problem**: Toast doesn't show up
**Solution**: Verify the page uses `admin-layout.php` and the toast container exists:
```html
<div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;"></div>
```

### Multiple Toasts Stacking

**Problem**: Toasts appear on top of each other
**Solution**: This is by design. Stacked toasts allow multiple notifications. To show one at a time instead:
```javascript
// Clear existing toasts first
document.querySelectorAll('.toast').forEach(t => t.remove());
showToast('Message', 'success');
```

### Toast Not Auto-Dismissing

**Problem**: Toast stays visible longer than expected
**Solution**: Check the duration parameter:
```javascript
showToast('Message', 'success', 5000); // 5 seconds
showToast('Message', 'success', 0);   // No auto-dismiss
```

### Wrong Icon or Color

**Problem**: Toast shows wrong icon or color
**Solution**: Use the correct type parameter:
```javascript
// Correct types:
showToast('Message', 'success');   // Green with ✓
showToast('Message', 'error');     // Red with ⚠
showToast('Message', 'warning');   // Yellow with △
showToast('Message', 'info');      // Cyan with ⓘ
```

## Testing

### Manual Testing

1. Navigate to any admin page
2. Perform an action (e.g., update user, submit form)
3. Verify toast appears in top-right corner
4. Verify toast disappears after 5 seconds
5. Click X button to manually dismiss
6. Test different toast types and messages

### Automated Testing Example

```javascript
// Test toast functionality
function testToast() {
    // Test success toast
    showToast('Test success notification', 'success');
    
    // Test error toast
    setTimeout(() => showToast('Test error notification', 'error'), 1000);
    
    // Test warning toast
    setTimeout(() => showToast('Test warning notification', 'warning'), 2000);
    
    // Test info toast
    setTimeout(() => showToast('Test info notification', 'info'), 3000);
}

// Run: testToast();
```

## API Reference Summary

| Function | Usage | Return |
|----------|-------|--------|
| `showToast(msg, type, duration)` | Display notification | void |
| `escapeHtml(text)` | Safely escape HTML | string |

## Performance Considerations

- Toasts are created on-demand and removed after dismissal
- Container uses fixed positioning (no layout reflow)
- Icons use lightweight Bootstrap icons
- Animation is GPU-accelerated (transform)
- Memory is automatically cleaned up

## Future Enhancements

Potential improvements for the toast system:

1. Toast position options (top-left, bottom-right, etc.)
2. Custom action buttons in toasts
3. Toast sound notifications
4. Toast history log
5. Toast templates for common messages
6. Animation options (slide, fade, bounce)

## Migration Checklist

When updating pages to use toasts:

- [ ] Replace all `alert()` calls with `showToast()`
- [ ] Use appropriate toast types for different scenarios
- [ ] Keep messages concise and action-oriented
- [ ] Test on multiple browsers
- [ ] Verify accessibility with screen readers
- [ ] Check mobile responsiveness
- [ ] Update any documentation

## Support

For issues or questions about the toast notification system:

1. Check the **Common Issues and Solutions** section above
2. Review the **Integration Examples** for usage patterns
3. Test in the browser console using `testToast()`
4. Check browser console for JavaScript errors

---

**Last Updated**: 2024
**Status**: Active and Maintained
**Compatibility**: Bootstrap 5.3.0+
