# SuluSU Voice — Final Acceptance Checklist

**Project:** Web-Based Feedback and Complaint Management System for Students and Faculty of Sulu State University
**Version:** 1.0
**Reviewer:** ___________________
**Date:** ___________________

---

## 1. Installation & Setup

- [ ] XAMPP Apache + MySQL running
- [ ] Database `sulusu_feedback_system` imported (16 tables + `login_attempts`)
- [ ] `config/database.php` credentials correct
- [ ] `config/security.php` present
- [ ] `.htaccess` files in root, `config/`, `includes/`, `uploads/`
- [ ] `uploads/complaints/` and `uploads/profiles/` writable
- [ ] `sulusu-logo.png` present in `assets/images/`
- [ ] Default admin can log in (`admin@sulusu.edu.ph` / `Admin@123`)

## 2. Public Pages

- [ ] Homepage loads, all sections render
- [ ] Navbar sticky + collapses on mobile
- [ ] Hero, How It Works, Why Use, Categories, About, Footer present
- [ ] Login page split-screen renders
- [ ] Register page loads all form fields
- [ ] Forgot password placeholder page loads
- [ ] Contact page loads (if built)

## 3. Authentication

- [ ] Register new student → success
- [ ] Register new faculty → success
- [ ] Duplicate email blocked
- [ ] Password mismatch blocked
- [ ] Weak password blocked
- [ ] Login with valid user → user dashboard
- [ ] Login with valid admin → admin dashboard
- [ ] Invalid login → generic error
- [ ] Inactive account blocked
- [ ] Login rate limit kicks in after 5 failed attempts
- [ ] Logout destroys session
- [ ] Forgot-password link doesn't 404

## 4. Student / Faculty Dashboard

- [ ] Welcome banner with name
- [ ] 4 stat cards (Total / Pending / In Progress / Resolved)
- [ ] Recent complaints list (empty state if none)
- [ ] Active announcements panel
- [ ] Notification bell badge
- [ ] Sidebar collapsible on desktop + slide-in on mobile

## 5. Complaint Submission

- [ ] Form loads with categories + departments
- [ ] Priority radio buttons styled
- [ ] File attachment accepts JPG/PNG/PDF up to 5 MB
- [ ] Reference number generated (`SULUSU-CMP-YYYY-NNNNN`)
- [ ] Success page shows reference
- [ ] Notification created for admins
- [ ] Notification created for the user
- [ ] Input validation rejects empty title / short description
- [ ] Oversized file rejected
- [ ] Wrong file type rejected

## 6. My Complaints

- [ ] List shows all submitted complaints
- [ ] Filters (search, status, priority, category) work
- [ ] Pagination works
- [ ] View detail opens full complaint
- [ ] Timeline renders
- [ ] Attachments downloadable
- [ ] Conversation thread works
- [ ] User can reply if not closed/rejected
- [ ] User rating appears when resolved

## 7. Admin Complaint Management

- [ ] List loads with all complaints
- [ ] Status tabs (counts) work
- [ ] Filters (search, priority, category, department, dates) work
- [ ] Sort by newest/oldest/priority works
- [ ] Detail page shows all info
- [ ] Status change updates DB and adds history
- [ ] Priority change works
- [ ] Department reassignment works
- [ ] Admin response posts correctly
- [ ] User receives notification
- [ ] Resolve marks `resolved_at` and notifies user
- [ ] Reject with reason works
- [ ] Close works
- [ ] Attachments viewable by admin

## 8. Categories & Departments

- [ ] Add category works
- [ ] Edit category works
- [ ] Deactivate hides category from user form
- [ ] Delete blocked if category in use
- [ ] Add department works
- [ ] Edit department works
- [ ] Toggle department works
- [ ] Delete blocked if department in use

## 9. Feedback

- [ ] Submit feedback with star rating
- [ ] My Feedback list shows entries
- [ ] Admin sees feedback list
- [ ] Opening feedback auto-advances `new → reviewed`
- [ ] Archive works
- [ ] Filters work

## 10. Inquiries

- [ ] Submit inquiry
- [ ] My Inquiries list shows statuses
- [ ] Detail shows user message on left
- [ ] Admin replies appear on right
- [ ] Auto-advance `new → answered`
- [ ] Admin can close/reopen
- [ ] User can't reply after closed

## 11. Notifications

- [ ] Bell badge shows unread count
- [ ] Dropdown lists recent 5
- [ ] Full notifications page loads
- [ ] Filter tabs (All/Unread) work
- [ ] Click marks read and redirects to target
- [ ] Mark all as read works
- [ ] Ownership enforced (can't read other users')

## 12. Announcements

- [ ] Admin creates published announcement
- [ ] Admin creates draft announcement
- [ ] Draft is hidden from users
- [ ] Publish toggle notifies users
- [ ] Expired announcements hidden from users
- [ ] User page lists active announcements
- [ ] User dashboard shows latest 4

## 13. User Management

- [ ] User list with filters
- [ ] View user profile with counts
- [ ] Deactivate blocks login
- [ ] Reactivate allows login
- [ ] Reset password works
- [ ] User notified on reset
- [ ] Delete blocked if complaints exist
- [ ] Delete succeeds for clean users

## 14. Reports & Analytics

- [ ] Report builder filters work
- [ ] Summary cards compute correctly
- [ ] Group-by options (status, priority, category, dept, month, user type) work
- [ ] CSV export downloads correct data
- [ ] Print view renders cleanly on A4
- [ ] Analytics KPIs accurate
- [ ] All 5 charts render
- [ ] Empty states handled

## 15. Profile & Settings

- [ ] User edits profile (name, contact, college)
- [ ] Avatar upload works
- [ ] Old avatar deleted on new upload
- [ ] Change password works with current verification
- [ ] Admin profile edit works
- [ ] Admin password change works
- [ ] Super-admin edits settings
- [ ] Regular admin gets read-only settings
- [ ] Super-admin creates new admin
- [ ] Super-admin edits admin role/status
- [ ] Delete self blocked
- [ ] Delete other admin works

## 16. Security

- [ ] All POST forms have CSRF tokens
- [ ] Missing CSRF token rejected
- [ ] Session cookie HttpOnly + SameSite=Lax
- [ ] Idle timeout works (test with short value)
- [ ] Login rate limit works
- [ ] `.htaccess` blocks `/config/` and `/includes/`
- [ ] `.htaccess` blocks `.sql`, `.md`, `.log` files
- [ ] Uploaded PHP cannot execute in `/uploads/`
- [ ] XSS escaping — try `<script>alert(1)</script>` in title → renders as text
- [ ] SQL injection — try `' OR 1=1 --` in search → no results, no error
- [ ] Security headers present (check DevTools Network)

## 17. Responsive Design

- [ ] Homepage renders on 375px (mobile)
- [ ] Homepage renders on 768px (tablet)
- [ ] Homepage renders on 1440px (desktop)
- [ ] Login page hides left panel below 992px
- [ ] Dashboard sidebar becomes overlay on mobile
- [ ] Sidebar closes on link tap (mobile)
- [ ] Stat cards 2-up on mobile, 4-up on desktop
- [ ] Tables scroll horizontally with hint gradient
- [ ] Modals fit viewport
- [ ] No horizontal scroll at 320px
- [ ] Charts reflow without overflow
- [ ] Print preview hides nav/sidebar

## 18. Performance & Stability

- [ ] Dashboard loads within 3 seconds with seeded data
- [ ] No PHP warnings/notices visible (check Console + page)
- [ ] No broken images
- [ ] No 404s in Network tab
- [ ] No CSP violations in Console
- [ ] Charts render without errors

## 19. Data Integrity

- [ ] All foreign keys resolve
- [ ] Deleting complaint removes its attachments/responses/history
- [ ] Reference numbers are sequential and unique
- [ ] `resolved_at` set only when status is `resolved`
- [ ] Notification `is_read` persists across sessions
- [ ] Activity logs record all major actions

## 20. Final Sign-off

| Role              | Name              | Signature         | Date       |
|-------------------|-------------------|-------------------|------------|
| Lead Developer    |                   |                   |            |
| Project Adviser   |                   |                   |            |
| System Tester     |                   |                   |            |
| Client Approver   |                   |                   |            |

---

**Overall Status:**  ☐ APPROVED   ☐ APPROVED WITH MINOR ISSUES   ☐ NEEDS REVISION

**Comments:**

_______________________________________________________________________

_______________________________________________________________________

_______________________________________________________________________