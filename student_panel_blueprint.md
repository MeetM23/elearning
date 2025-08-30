# 🎓 Student Panel — Functional Blueprint (Reusing Existing Pages)

> Goal: Implement the complete **student flow** using the files you already have, adding only what’s missing. No unnecessary new files.

---

## ✅ Files to Reuse (already in your project)
- `student_dashboard.php` → Student landing page (contains “Browse Courses” button)
- `courses.php` → Catalog page (list & filter courses)
- `course_details.php` → Single course detail page

## ➕ Files to Add (only if NOT present)
- `payment.php` → **Dummy real-time payment** screen (simple QR + “I have paid”)
- `student_course_view.php` → Start course + view progress
- `student_courses.php` → “My Enrolled Courses” list

> If any of the above files **already exist** in your repo, **do not create new ones**; just update them to match this blueprint.

---

## 🔒 Global Requirements
- Ensure **student login** is required on all student pages (`includes/auth.php`).
- Use your existing DB connection (`includes/db_connect.php`).
- Tables assumed:
  - `courses(id, instructor_id, title, description, category_id, price, thumbnail, status, created_at)`
  - `users(id, name, email, role, …)`
  - `enrollments(id, course_id, student_id, enrolled_at, progress)` → add **`progress` INT default 0** if not present.
  - `categories(id, name)` (for subject filter)

---

## 1) `student_dashboard.php` → Browse Courses
**Purpose:** Entry point for students.

**What to show:**
- Quick stats: *total enrolled*, *last enrolled course*, *recent activity* (optional)
- Big CTA button: **Browse Courses** → links to `courses.php`

**Routing:**
- Button link: `courses.php` (no params by default)
- Optional message area to show flash messages after enroll/payment.

**Edge cases:**
- If not logged in as student → redirect to login.
- If no enrollments yet → show friendly empty state.

---

## 2) `courses.php` → Catalog with Filters
**Purpose:** Let students view and filter all available courses.

**Filters (GET params):**
- `subject` → category id (e.g., `?subject=3`)
- `price_type` → `free` | `paid` (quick toggle)
- `min_price` & `max_price` → numeric range
- `q` → keyword search on title/description
- `sort` → `newest` | `price_low` | `price_high`

**UI Blocks:**
- **Filter Bar** (top): category dropdown, price toggle, min–max inputs, search box, sort select, **Apply** button
- **Results Grid/List**: card per course → title, price, category, instructor, thumbnail, short description
- **Actions:** “View Details” → `course_details.php?id={course_id}`

**Behavior:**
- Show total results count + active filter chips (removable).
- Pagination if item count is large (optional).

**Data Needed:**
- Categories list (for dropdown)
- For each course: `id, title, price, category, instructor, thumbnail, status` (only show `status = active/approved`).

**Security:**
- Only show courses with status = *Active/Approved*.
- Sanitize all GET params; default safe values.

**Empty State:**
- “No courses match your filters” with a **Reset Filters** link.

---

## 3) `course_details.php` → Course Detail + Enroll
**Purpose:** Show full details and start the enrollment flow.

**Show:**
- Title, thumbnail, full description
- Price (₹0 for free)
- Category + Instructor info
- What you’ll learn (bullet list) — optional
- “Already Enrolled?” banner with *Go to Course* button if the student has an enrollment already.

**Primary Action (based on price):**
- **Free course:** Button → “Enroll Now” → creates enrollment then redirects to `student_course_view.php?id={course_id}` with success message.
- **Paid course:** Button → “Enroll (Go to Payment)” → redirects to `payment.php?course_id={course_id}`.

**Safeguards:**
- If course is inactive or not found → show 404/state message.
- Prevent enrolling twice (check for existing enrollment).

---

## 4) `payment.php` → Dummy Real‑Time Payment
**Purpose:** Simulate a simple payment step (no real gateway).

**Page shows:**
- Course title + price summary
- A **static QR image** (put a file like `/assets/img/dummy-qr.png`) or a simple “Scan to Pay” box.
- A confirmation control: **“I have paid”** (primary button).

**On “I have paid”:**
- Create an `enrollments` row with `student_id`, `course_id`, `enrolled_at=NOW()`, `progress=0` (if not enrolled already).
- Redirect to **`student_course_view.php?id={course_id}`** with a success toast: “Payment received. You’re enrolled!”

**Optional (nice to have):**
- A lightweight transaction log table `payments(id, student_id, course_id, amount, status, paid_at)` (purely informational).

**Edge cases:**
- If the student is already enrolled → skip enrollment and go straight to `student_course_view.php`.
- Validate that the course exists and is purchasable.

---

## 5) `student_course_view.php` → Start Learning + Progress
**Purpose:** Provide access to course materials and track completion.

**Show:**
- Course header (title, instructor, thumbnail)
- **Content sections** (videos, PDFs, links) from your existing storage (`/uploads/` structure)
- **Progress widget**:
  - Display `progress%` from `enrollments`
  - Controls: “Mark section as done” → increments progress in simple steps (e.g., 0 → 25 → 50 → 75 → 100) or based on material count.

**Behavior:**
- If user is **not enrolled** → hide content and show “Enroll first” → button back to `course_details.php?id={course_id}`.
- Keep an activity log (optional).

**Notes:**
- For first version, keep progress logic simple (manual button or per‑item checkbox).

---

## 6) `student_courses.php` → My Enrolled Courses
**Purpose:** Show the student’s learning library.

**List shows:**
- Course title + thumbnail
- Instructor name
- `enrolled_at` date
- **Progress %** badge
- Action: **View** → `student_course_view.php?id={course_id}`

**Empty State:**
- “You haven’t enrolled in any course yet.” + **Browse Courses** button.

---

## 🔗 End‑to‑End Flow (URLs)
1. `student_dashboard.php` → **Browse Courses** → `courses.php`
2. `courses.php` → **View Details** → `course_details.php?id={course_id}`
3. `course_details.php` →
   - If **free** → **Enroll** → create enrollment → `student_course_view.php?id={course_id}`
   - If **paid** → **Enroll (Go to Payment)** → `payment.php?course_id={course_id}` → **I have paid** → create enrollment → `student_course_view.php?id={course_id}`
4. Student later checks **My Courses** → `student_courses.php`

---

## 🧭 Navigation / Buttons (consistency)
- Header (student area):
  - Dashboard | Browse Courses | My Courses | Logout
- On course cards:
  - “View Details”
- On details page:
  - “Enroll Now” (free) OR “Enroll (Go to Payment)” (paid)
- On payment page:
  - “I have paid” → redirect & enroll
- On learning page:
  - “Back to My Courses”

---

## ⚠️ Validation & Security (important)
- **Role check**: ensure `role = student` for all student pages.
- **Ownership check**: `student_course_view.php` must verify the enrollment belongs to the current student.
- **Double enrollment**: prevent duplicates.
- **Input safety**: sanitize `id`, `course_id`, filter params.
- **Status filter**: list only `status = active/approved` courses.
- **Graceful errors**: user‑friendly messages for missing/invalid IDs.

---

## 🧪 QA Checklist
- [ ] “Browse Courses” opens catalog from dashboard
- [ ] Filters work (subject, price type, ranges, search, sort)
- [ ] Details page shows correct info (free vs paid handling)
- [ ] Payment page displays QR and confirms enrollment
- [ ] Enrollment created exactly once per student/course
- [ ] Start course page loads only for enrolled students
- [ ] Progress updates and persists
- [ ] “My Courses” lists accurate items with progress
- [ ] All redirects and success/error messages are clear

---

## 📌 Implementation Notes (no code)
- Keep all page routes as described; **reuse your existing files** (`courses.php`, `course_details.php`, `student_dashboard.php`).
- Add **only** the missing pages (`payment.php`, `student_course_view.php`, `student_courses.php`) if they are not already present.
- Use your `uploads/` for materials; for the QR, place a static image `assets/img/dummy-qr.png`.
- Show brief toast/alert messages after enroll/payment to confirm actions.
- Start with very simple progress logic; refine later if needed.
