# Session Timeout and Auto-Logout Implementation

## Task 15.1: Implement session timeout and auto-logout

**Requirement 1.8:** WHEN a session exceeds 30 minutes of inactivity, THE Admin_Panel SHALL automatically log out the Admin_User

### Overview

This implementation provides automatic session timeout and auto-logout functionality for the ApexTrade Admin Panel with the following features:

1. **30-minute inactivity timeout** - Sessions automatically expire after 30 minutes without activity
2. **Activity tracking** - Monitors user interactions (mouse movement, clicks, keyboard input, scrolling)
3. **Warning modal** - Displays 2 minutes before logout to allow users to extend their session
4. **Auto-logout** - Redirects to login page after timeout expires
5. **Session message** - Shows appropriate message on login page explaining why user was logged out

### Implementation Details

#### 1. Client-Side Session Timeout (JavaScript)

**File:** `views/layouts/admin-layout.php` (lines 249-330)

**Key Features:**
- Tracks last activity timestamp
- Runs continuous check every second
- Shows warning modal 2 minutes before logout
- Auto-redirects to logout after 30 minutes of inactivity
- Activity events tracked:
  - `mousemove` - User moving mouse
  - `click` - User clicking elements
  - `keypress` - User pressing keyboard
  - `scroll` - User scrolling page

**Constants:**
```javascript
INACTIVITY_TIMEOUT = 30 * 60 = 1800 seconds (30 minutes)
WARNING_BEFORE_LOGOUT = 2 * 60 = 120 seconds (2 minutes)
```

**Functions:**
- `resetActivityTimer()` - Resets the timer when activity is detected
- `getSecondsSinceLastActivity()` - Returns current inactivity duration
- `showSessionWarning()` - Displays warning modal with countdown

#### 2. Session Warning Modal

**File:** `views/layouts/admin-layout.php` (lines 332-354)

**Features:**
- Static backdrop (cannot dismiss by clicking outside)
- Non-dismissible keyboard (cannot dismiss with ESC key)
- Shows countdown timer of seconds remaining
- "Continue Working" button extends session
- "Logout Now" button immediately ends session
- Professional warning message explaining inactivity

**Display Logic:**
- Shown 120 seconds (2 minutes) before auto-logout
- Countdown timer updates every second
- Auto-redirects to logout if user doesn't interact

#### 3. Authentication Check

**File:** `includes/auth.php` (existing, leveraged)

**Server-side validation:**
- Checks if session token is present and valid
- Checks login timestamp against session lifetime
- Checks last activity timestamp against inactivity timeout
- Redirects to login if expired or inactive

**Note:** Server-side checks provide defense-in-depth alongside client-side timeout

#### 4. Logout Handler

**File:** `public/admin/logout.php`

**Enhanced Features:**
- Destroys session completely
- Accepts optional query parameters:
  - `?timeout=1` - Session expired due to inactivity
  - `?manual=1` - User clicked logout manually
- Passes reason to login page for user feedback

#### 5. Login Page Updates

**File:** `public/admin/index.php`

**New Features:**
- Detects timeout and logout messages from query parameters
- Displays appropriate message:
  - **Timeout message:** "Your session was closed due to inactivity (30 minutes without action). Please log in again."
  - **Logout message:** "You have been successfully logged out."

### User Experience Flow

```
1. Admin logs in to panel
   └─ Session timer starts

2. Admin performs actions (click, type, mouse move, scroll)
   └─ Activity detected
   └─ Timer resets to 30 minutes

3. After 30 minutes of NO activity
   ├─ 28 minutes pass... no activity
   └─ Timer shows 2 minutes remaining

4. At 28 minutes mark (2 minutes before logout)
   ├─ Warning modal displays
   ├─ Countdown shows: 120, 119, 118... seconds
   └─ Session still active

5. Admin has two options:
   
   Option A: Click "Continue Working"
   ├─ Modal closes
   ├─ Timer resets to 30 minutes
   └─ Admin can continue working
   
   Option B: Inactivity continues OR clicks "Logout Now"
   ├─ At 30 minutes: Auto-redirect to logout
   ├─ Session destroyed
   ├─ Browser redirected to login page
   └─ Shows: "Session Expired - Your session was closed due to inactivity"

6. Admin logs in again
   └─ New session starts
```

### Security Benefits

1. **Prevents unauthorized access** - Unattended sessions automatically expire
2. **Protects sensitive actions** - Admin panel remains secure if left unattended
3. **Compliance** - Meets security best practices for financial systems
4. **User notification** - Clear messaging explains why session expired
5. **Activity tracking** - Different events all trigger reset for genuine activity
6. **Server-side validation** - Server also checks session validity on every request

### Testing

#### Manual Testing:

1. **Login to admin panel** (`/admin/index.php`)
2. **Leave inactive for 28 minutes** - Warning modal displays
3. **Click "Continue Working"** - Session extends another 30 minutes
4. **Leave inactive for 30 minutes** - Auto-logout occurs, redirected to login with timeout message
5. **Try server request after timeout** - Server-side check rejects and redirects to login

#### Automated Testing:

A test page has been created: `public/test-session-timeout.html`

**Test Coverage:**
- Test 1: Configuration validation (constants are correct)
- Test 2: Inactivity timer functionality
- Test 3: Warning modal display
- Test 4: Event listeners registration
- Test 5: Activity tracking across different event types

**How to run:**
1. Access: `http://localhost/apextrade-php-frontend/test-session-timeout.html`
2. Click "Simulate User Activity" to test timer reset
3. Click "Force Show Warning Modal" to test modal display
4. Use individual event test buttons to verify listener response

### Configuration

To adjust timeout settings, modify these constants in `views/layouts/admin-layout.php`:

```javascript
// Change 30-minute timeout:
const INACTIVITY_TIMEOUT = 30 * 60; // Change to desired seconds

// Change 2-minute warning time:
const WARNING_BEFORE_LOGOUT = 2 * 60; // Change to desired seconds
```

### Files Modified

1. **`views/layouts/admin-layout.php`** (PRIMARY)
   - Added improved session timeout JavaScript (lines 249-330)
   - Updated session warning modal (lines 332-354)
   - Added session warning countdown element
   - Fixed modal configuration with proper Bootstrap 5 attributes

2. **`public/admin/logout.php`** (MODIFIED)
   - Enhanced to handle timeout/logout query parameters
   - Passes reason to login page

3. **`public/admin/index.php`** (MODIFIED)
   - Added detection of logout messages from query parameters
   - Displays appropriate timeout or logout notification

4. **`public/test-session-timeout.html`** (NEW)
   - Test suite for validating session timeout implementation
   - Includes 5 comprehensive test scenarios
   - Interactive buttons to test event listeners and functionality

### Browser Compatibility

- ✅ Chrome/Edge 90+
- ✅ Firefox 88+
- ✅ Safari 14+
- ✅ All modern browsers supporting ES6

### Event Listeners

The implementation tracks these DOM events with capturing phase (third parameter = true):

```javascript
mousemove    - User moving mouse
click        - User clicking any element
keypress     - User pressing keyboard keys
scroll       - User scrolling content
```

Each event resets the timer, ensuring legitimate activity keeps the session alive.

### Edge Cases Handled

1. **Multiple modal shows** - Flag prevents showing warning multiple times
2. **Activity during warning** - Closing modal and clicking "Continue" resets timer
3. **Page navigation** - Timer persists across page loads within same session
4. **Modal closure** - Warning modal cannot be dismissed by clicking outside
5. **Server-side validation** - Failsafe if client-side check bypassed

### Future Enhancements

1. **Session renewal** - API endpoint to renew server-side session
2. **Activity logging** - Record all activity timestamps for audit
3. **Customizable timeouts** - Per-admin-role timeout settings
4. **Remember me** - Optional extended session for trusted devices
5. **Smooth logout** - Save draft data before forcing logout

### Compliance

✅ **Requirement 1.8:** Session exceeds 30 minutes of inactivity → auto-logout
✅ **Requirement 21.1:** Authentication checks on all protected pages (existing)
✅ **Requirement 21.3:** Handle 401 unauthorized responses (existing in API client)

### Support

For issues or questions about session timeout:
1. Check browser console for JavaScript errors
2. Verify Session class is working correctly
3. Check server logs for session validation errors
4. Test with `test-session-timeout.html` to isolate issues
