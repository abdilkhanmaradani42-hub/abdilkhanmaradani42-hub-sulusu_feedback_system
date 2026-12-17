# SuluSU Voice — Responsive Testing Checklist

## Test Widths

| Label  | Width    | Device Example            |
|--------|----------|---------------------------|
| XXS    | 320–375  | iPhone SE, small Android  |
| XS     | 376–575  | iPhone 12 mini, Pixel 5   |
| SM     | 576–767  | Large phones (landscape)  |
| MD     | 768–991  | iPad Mini, tablets        |
| LG     | 992–1199 | iPad, small laptops       |
| XL     | 1200+    | Desktop / large laptop    |

## Test Matrix

Use browser DevTools → Toggle Device Toolbar → set custom width.
Test each page at widths: **375, 414, 768, 1024, 1440**.

### Public Pages

- [ ] **`index.php` (Homepage)**
  - Hero stacks, buttons full width on mobile
  - Hero visual card stays readable
  - "How It Works" 4 cards stack 1-up on mobile, 2-up on tablet
  - "Why Use" 6 cards stack 1-up mobile, 2-up tablet, 3-up desktop
  - Category chips wrap cleanly
  - About split → stacked column on mobile
  - Footer columns collapse to 1 (or 2) columns

- [ ] **`login.php`**
  - Left brand panel hidden below 992px
  - Mobile logo appears at top of card
  - Form fields full width, buttons full width
  - No horizontal scroll

- [ ] **`register.php`**
  - Two-column fields stack to 1-up
  - Password fields stack
  - Terms checkbox reachable
  - Submit button full width

- [ ] **`forgot_password.php`**
  - Card centers, text readable on 320px

### User Dashboard

- [ ] **`user/dashboard.php`**
  - Sidebar slides in from left with dark backdrop
  - Hamburger opens/closes sidebar
  - Stat cards 2-up on mobile, 4-up on desktop
  - Welcome banner text does not overflow
  - Recent complaints table scrolls horizontally with visible hint
  - Announcements list readable
  - Notification bell dropdown fits viewport

- [ ] **`user/complaints/submit.php`**
  - Priority radio cards stack 2-up on mobile
  - Description textarea full width
  - Guidelines panel moves below form on mobile
  - Submit button full width

- [ ] **`user/complaints/index.php`**
  - Filter row stacks vertically
  - Table scrolls horizontally
  - Pagination readable

- [ ] **`user/complaints/view.php`**
  - Header card stacks
  - Info cards 1-up on mobile, 2-up on tablet
  - Description readable
  - Attachments full width
  - Conversation avatars shrink to 34px on ≤575
  - Reply form full width
  - Timeline panel moves below content

- [ ] **`user/feedback/submit.php`** & **`user/feedback/index.php`**
  - Star picker works on touch
  - Table scrolls

- [ ] **`user/inquiries/submit.php`** & **`view.php`**
  - Conversation bubbles align correctly
  - Long messages wrap

- [ ] **`user/notifications/index.php`**
  - Filter tabs scroll horizontally if needed
  - Notification rows wrap cleanly

- [ ] **`user/announcements.php`**
  - Cards full width, content readable

- [ ] **`user/profile/index.php`** & **`change_password.php`**
  - Avatar section stacks above form
  - Form fields 1-up

### Admin Dashboard

- [ ] **`admin/dashboard.php`**
  - Sidebar overlay works
  - Stat cards 2-up on mobile, 4-up on desktop
  - 3 charts reflow: doughnut full width, trend full width, bar full width
  - Recent complaints table scrolls

- [ ] **`admin/complaints/index.php`**
  - Status tabs scroll horizontally
  - Filter form stacks
  - Table scrolls

- [ ] **`admin/complaints/view.php`**
  - Manage panel moves below content
  - Modals (resolve/reject) fit viewport
  - Buttons full width in modals

- [ ] **`admin/categories/index.php`** & **`admin/departments/index.php`**
  - Add modal fits, fields stack
  - Table scrolls

- [ ] **`admin/feedback/index.php`** & **`admin/inquiries/index.php`**
  - Filters stack
  - Table scrolls

- [ ] **`admin/announcements/index.php`**, **`create.php`**, **`edit.php`**
  - Form fields stack
  - Publishing panel moves below content on mobile

- [ ] **`admin/users/index.php`** & **`view.php`**
  - User profile header wraps
  - Activity cards 2-up
  - Timeline sections stack

- [ ] **`admin/reports/index.php`**, **`print.php`**, **`analytics.php`**
  - Filter grid stacks
  - Charts reflow
  - Print view: layout fits A4 in Print Preview

- [ ] **`admin/settings/index.php`**, **`profile.php`**, **`admins.php`**
  - Form rows stack
  - Modal for admin create/edit fits viewport

## Common Issues to Verify

- [ ] No horizontal scrollbar on any page at 320px
- [ ] All buttons are at least 40px tall on touch devices
- [ ] All inputs have visible focus rings
- [ ] All tables that overflow show the scroll hint gradient
- [ ] All modals close properly by tapping backdrop or X
- [ ] All dropdowns stay within viewport
- [ ] Sidebar overlay covers full screen with dark backdrop
- [ ] Sidebar closes automatically when a nav link is tapped
- [ ] Chart canvases never exceed container width
- [ ] Font sizes remain ≥ 14px on mobile
- [ ] Text does not overlap on stat cards
- [ ] Toast/alert messages are dismissible on mobile
- [ ] Print preview hides nav/sidebar/topbar/footers

## Device Test Log (optional)

| Date       | Device         | Page Tested | Result | Notes |
|------------|----------------|-------------|--------|-------|
|            | iPhone 12      | Homepage    |        |       |
|            | Samsung A52    | Dashboard   |        |       |
|            | iPad Mini      | Complaints  |        |       |