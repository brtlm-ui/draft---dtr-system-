# Database Migration Summary

## ✅ Current vs Required Schema

### What You Have Now (26 columns)
```
✓ record_id
✓ employee_id
✓ work_date
✓ clock_in_am, clock_out_am
✓ clock_in_pm, clock_out_pm
✓ am_in, am_out (boolean flags)
✓ pm_in, pm_out (boolean flags)
✓ edited_at, edited_by_admin
✓ created_at, updated_at
✓ is_edited
✓ clock_in_am_taken, clock_out_am_taken
✓ clock_in_pm_taken, clock_out_pm_taken
... (other admin fields)
```

### What You NEED to Add (28 NEW columns)

#### 1. **STATUS COLUMNS** (4 columns) - Mark if entry was on-time, late, etc.
```sql
✗ am_in_status        -- 'ON TIME', 'LATE', 'ABSENT', etc.
✗ am_out_status
✗ pm_in_status
✗ pm_out_status
```
**Why:** KPI calculations need to know which entries were on-time vs late

---

#### 2. **TIME DIFFERENCE COLUMNS** (8 columns) - How many minutes off schedule
```sql
✗ am_in_diff_minutes     -- Positive = late, Negative = early
✗ am_out_diff_minutes    -- Positive = overtime, Negative = early leave
✗ pm_in_diff_minutes
✗ pm_out_diff_minutes
```
**Why:** Needed to calculate overtime hours, lateness metrics, etc.

---

#### 3. **REASON COLUMNS** (4 columns) - What employees submit as explanation
```sql
✗ am_in_reason        -- "Had traffic", "Emergency", etc.
✗ am_out_reason
✗ pm_in_reason
✗ pm_out_reason
```
**Why:** Stores employee's explanation for violations

---

#### 4. **REASON SUBMISSION TIMESTAMP** (4 columns) - When reason was submitted
```sql
✗ am_in_reason_timestamp
✗ am_out_reason_timestamp
✗ pm_in_reason_timestamp
✗ pm_out_reason_timestamp
```
**Why:** Track when reason was submitted; used in audit trail

---

#### 5. **REASON STATUS** (4 columns) - Pending, Approved, or Rejected
```sql
✗ am_in_reason_status     -- 'pending', 'approved', 'rejected'
✗ am_out_reason_status
✗ pm_in_reason_status
✗ pm_out_reason_status
```
**Why:** Track approval workflow status

---

#### 6. **ADMIN APPROVAL INFO** (8 columns) - Who approved and when
```sql
✗ am_in_approved_by       -- Employee ID of approving admin
✗ am_out_approved_by
✗ pm_in_approved_by
✗ pm_out_approved_by

✗ am_in_approved_at       -- Timestamp of approval
✗ am_out_approved_at
✗ pm_in_approved_at
✗ pm_out_approved_at
```
**Why:** Audit trail - who approved/rejected and when

---

#### 7. **APPROVAL NOTES** (4 columns) - Optional admin comments
```sql
✗ am_in_approval_notes    -- "Approved - traffic jam confirmed"
✗ am_out_approval_notes
✗ pm_in_approval_notes
✗ pm_out_approval_notes
```
**Why:** Admins can add notes when approving/rejecting

---

## 📊 Column Breakdown

| Category | Count | Examples |
|----------|-------|----------|
| Status | 4 | ON TIME, LATE, ABSENT |
| Time Differences | 8 | Minutes late/early |
| Reasons | 4 | Employee explanations |
| Reason Timestamps | 4 | When submitted |
| Reason Status | 4 | pending/approved/rejected |
| Approval Info | 8 | Who approved, when |
| Approval Notes | 4 | Admin comments |
| **TOTAL** | **28** | - |

---

## 🚀 How to Apply Migration

### Option 1: Using MySQL Command Line
```bash
mysql -u root -p employee_dtr < docs/MIGRATE.sql
mysql -u root -p employee_dtr < docs/views.sql
```

### Option 2: Using PhpMyAdmin
1. Go to **PhpMyAdmin** (http://localhost/phpmyadmin)
2. Select database `employee_dtr`
3. Click **Import** tab
4. Upload `docs/MIGRATE.sql`
5. Click **Go**
6. Then repeat for `docs/views.sql`

### Option 3: Manual via PhpMyAdmin SQL Panel
1. Go to **SQL** tab in PhpMyAdmin
2. Copy contents of `docs/MIGRATE.sql`
3. Paste into SQL editor
4. Click **Execute**
5. Repeat for `docs/views.sql`

---

## ✅ Verify Migration Success

After running the migration, check that all columns exist:

```sql
DESCRIBE time_record;
```

You should see all these new columns in the output:
- am_in_status, am_out_status, pm_in_status, pm_out_status
- am_in_diff_minutes, am_out_diff_minutes, pm_in_diff_minutes, pm_out_diff_minutes
- am_in_reason, am_out_reason, pm_in_reason, pm_out_reason
- am_in_reason_timestamp, am_out_reason_timestamp, pm_in_reason_timestamp, pm_out_reason_timestamp
- am_in_reason_status, am_out_reason_status, pm_in_reason_status, pm_out_reason_status
- am_in_approved_by, am_out_approved_by, pm_in_approved_by, pm_out_approved_by
- am_in_approved_at, am_out_approved_at, pm_in_approved_at, pm_out_approved_at
- am_in_approval_notes, am_out_approval_notes, pm_in_approval_notes, pm_out_approval_notes

---

## ⚠️ Important Notes

### Safe to Run
- ✅ Uses `IF NOT EXISTS` - won't error if columns already exist
- ✅ Doesn't modify existing data
- ✅ Adds defaults for all new columns
- ✅ No data loss

### Data Initialization
- New columns will be NULL/empty for existing records
- System will handle nulls gracefully
- KPI calculations will automatically include/exclude null values

### Performance
- After migration, run `docs/views.sql` to create views and indexes
- Views provide optimized queries for KPI dashboard
- Indexes speed up filtering by date/employee

---

## 📋 Required Column Summary

**Total columns needed: 28 new columns**

After migration, `time_record` table will have ~54 total columns:
- Original 26 columns (clock times, etc.)
- Plus 28 new columns (statuses, reasons, approvals)

All system features depend on these columns being present:
- ✅ KPI Dashboard (needs status & diff columns)
- ✅ Reports (needs all columns for CSV export)
- ✅ Printables (uses clock times + status)
- ✅ Reason Management (needs reason + status + approval columns)

---

## 🎯 Next Steps

1. **Run migration:** `mysql -u root -p employee_dtr < docs/MIGRATE.sql`
2. **Run views:** `mysql -u root -p employee_dtr < docs/views.sql`
3. **Verify:** `DESCRIBE time_record;` in MySQL
4. **Test validation:** `php tests/validate_kpis.php`
5. **Access dashboards:** http://localhost/dtr-system/admin/kpi_dashboard.php

---

**Migration Status:** ✅ Ready to deploy
**Estimated Run Time:** < 1 second
**Data Loss Risk:** None (safe to run anytime)
