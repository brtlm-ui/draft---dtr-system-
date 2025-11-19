# DTR System - KPIs, Reports & Printables Documentation

## Overview

The DTR (Daily Time Record) System includes enterprise-grade KPI dashboards, flexible reporting, and print-ready documents for attendance tracking and payroll workflows.

---

## 1. Key Performance Indicators (KPIs)

### Access
- **Admin URL:** `/admin/kpi_dashboard.php`

### Available KPIs

#### 1.1 On-Time Rate (%)
- **Definition:** Percentage of clock-in entries with status "ON TIME" out of total clock-ins.
- **Formula:** (ON TIME entries / Total entries) × 100
- **Use Case:** Monitor attendance discipline and timeliness trends.
- **Trend Chart:** Daily on-time % for the selected date range.

#### 1.2 Average Daily Hours
- **Definition:** Average total hours worked per day across all records.
- **Formula:** AVG(AM hours + PM hours per day)
- **Use Case:** Identify under/overwork trends and capacity issues.

#### 1.3 Total Overtime Hours
- **Definition:** Sum of all overtime minutes (positive clock-out differences with "OVERTIME" status).
- **Formula:** SUM(overtime_minutes) / 60
- **Use Case:** Track overtime spending and burnout risk.

#### 1.4 Average Lateness (minutes)
- **Definition:** Average minutes late for entries marked "LATE".
- **Use Case:** Measure severity of tardiness.

#### 1.5 Late Incidents Count
- **Definition:** Total number of "LATE" entries in the range.
- **Use Case:** Track frequency of lateness.

#### 1.6 Pending Reasons
- **Definition:** Count of submitted reasons awaiting admin approval.
- **Use Case:** Quick indicator of workflow backlog; link to `/admin/manage_reasons.php`.

### KPI API Endpoint

**URL:** `/api/kpis.php`

**Query Parameters:**
- `start_date` (optional, default: -30 days)
- `end_date` (optional, default: today)
- `employee_id` (optional, returns KPIs for single employee if provided)

**Response Example:**
```json
{
  "success": true,
  "range": {"start": "2025-10-15", "end": "2025-11-13"},
  "kpis": {
    "on_time_rate": {"numerator": 156, "denominator": 180, "pct": 86.67},
    "average_daily_hours": {"avg_hours": 8.42},
    "total_overtime": {"overtime_hours": 12.5, "overtime_minutes": 750},
    "average_lateness": {"avg_late_minutes": 8.3},
    "late_incidents": {"late_incidents": 24},
    "pending_reasons": {"pending_reasons": 3}
  }
}
```

### KPI Timeseries API (Trends)

**URL:** `/api/kpi_timeseries.php`

**Query Parameters:**
- `metric` (required, currently supports: `on_time_rate`)
- `start_date` (optional, default: -30 days)
- `end_date` (optional, default: today)
- `employee_id` (optional)

**Response Example:**
```json
{
  "success": true,
  "metric": "on_time_rate",
  "labels": ["2025-10-15", "2025-10-16", ...],
  "values": [82.5, 85.0, 80.3, null, ...],
  "range": {"start": "2025-10-15", "end": "2025-11-13"}
}
```

---

## 2. Reports

### Access
- **Admin URL:** `/admin/reports.php`

### Report Types

#### 2.1 Daily Attendance Report
- **Preview:** See first 200 rows in the browser
- **Export:** Full CSV file with all columns
- **Columns:** Record ID, Employee ID, Name, Date, AM In/Out with times, statuses, diffs, reasons, reason statuses
- **Use Case:** Daily supervision, audits, payroll verification
- **Format:** CSV (universal Excel/Google Sheets compatible)

#### 2.2 Printable Single Record
- **URL:** `/print/record.php?id=RECORD_ID`
- **Contents:** One-day attendance slip with all 4 entries, statuses, time differences, reasons, and signature lines
- **Use Case:** Employee sign-off, manager review, filing
- **Output:** Print-optimized HTML (A4, portrait)

#### 2.3 Printable Monthly Timesheet
- **URL:** `/print/monthly_timesheet.php?employee_id=EMP_ID&year=2025&month=11`
- **Contents:** Each day of the month with clock times, hours, status remarks
- **Summary:** Total hours and incidents for the month
- **Use Case:** Payroll sign-off, employee monthly review
- **Output:** Print-optimized HTML (A4)

### Report API Endpoint

**URL:** `/api/reports.php`

**Query Parameters:**
- `action` (required): `preview_daily` or `export_daily`
- `start_date` (required)
- `end_date` (required)
- `employee_id` (optional)

**Example Requests:**
```
GET /api/reports.php?action=preview_daily&start_date=2025-11-01&end_date=2025-11-13
GET /api/reports.php?action=export_daily&start_date=2025-11-01&end_date=2025-11-13&employee_id=E001
```

### Report Limits & Pagination
- **Preview:** Limited to first 200 rows
- **Export:** No hard limit; for very large exports (1000+ rows), the server streams data to avoid memory issues
- **Recommended:** Filter by date range (typically monthly) or employee to keep exports manageable

---

## 3. Printables

### Print Stylesheet
- **File:** `/assets/css/print.css`
- **Features:**
  - A4 page size (210mm × 297mm)
  - Portrait orientation with 15mm margins
  - Page-break support (CSS: `.page-break { page-break-after: always; }`)
  - Print-optimized colors (black text, minimal backgrounds)
  - Signature boxes with underlines

### How to Print

#### From Browser
1. Navigate to printable URL (e.g., `/print/record.php?id=123`)
2. Click **Print** button or press `Ctrl+P` / `Cmd+P`
3. Select printer and page settings
4. Save as PDF or print directly

#### From Admin Reports
1. Open `/admin/reports.php`
2. Apply filters and click **Preview**
3. Click **Print** button on a row to open that day's record
4. Use browser print dialog

#### From Code (AJAX/JavaScript)
```javascript
window.open('/print/record.php?id=123', '_blank');
// Then the user presses Ctrl+P or clicks the Print button
```

### Print Page Examples

**Single Record** (`/print/record.php?id=123`)
```
┌─────────────────────────────────────┐
│         DAILY TIME RECORD           │
│  John Doe — E001                    │
│  Date: November 13, 2025            │
├─────────────────────────────────────┤
│ Period   │ Time    │ Status    │ ... │
├─────────────────────────────────────┤
│ AM In    │ 08:02   │ LATE      │ ... │
│ AM Out   │ 12:00   │ ON TIME   │ ... │
│ PM In    │ 13:00   │ ON TIME   │ ... │
│ PM Out   │ 17:15   │ OVERTIME  │ ... │
├─────────────────────────────────────┤
│ __________ Employee Sig    __________ │
│ __________ Supervisor Sig             │
└─────────────────────────────────────┘
```

**Monthly Timesheet** (`/print/monthly_timesheet.php?employee_id=E001&year=2025&month=11`)
```
┌──────────────────────────────────────────────┐
│      MONTHLY TIMESHEET                       │
│  John Doe — E001                             │
│  Period: November 2025                       │
├──────────────────────────────────────────────┤
│ Date      │ AM In  │ AM Out │ PM In │ ... hrs │
├──────────────────────────────────────────────┤
│ Nov 01    │ 08:00  │ 12:00  │ 13:00 │ ... 8.5 │
│ Nov 02    │ —      │ —      │ —     │ ... —   │
│ ...                                          │
│ Monthly Total                         ... hrs │
└──────────────────────────────────────────────┘
```

---

## 4. SQL Views & Optimization

### Installation
Run the following script to create SQL views and indexes:
```bash
mysql -u root employee_dtr < docs/views.sql
```

### Available Views

#### 4.1 `v_employee_daily_hours`
Aggregates hours, late incidents, and overtime per employee per day.

#### 4.2 `v_employee_monthly_summary`
Monthly totals: hours, late incidents, overtime, approved/pending reasons per employee.

#### 4.3 `v_daily_on_time_rate`
Company-wide daily on-time percentage.

#### 4.4 `v_reasons_audit`
All submitted reasons in audit-friendly format (reason text, submission time, approval status).

### Indexes Added
- `idx_work_date` on `time_record(work_date)`
- `idx_employee_date` on `time_record(employee_id, work_date)`
- `idx_am_in_status` on `time_record(am_in_status)`
- `idx_pm_in_status` on `time_record(pm_in_status)`

These views and indexes significantly speed up KPI and report queries.

---

## 5. Testing & Validation

### Run Test Suite
```bash
php tests/validate_kpis.php
```

This script validates:
- All 6 KPI helper functions work correctly
- Database connectivity
- Sample data availability
- Helper function dependencies

### Expected Output
```
=== DTR System KPI & Report Validation ===
Test Date Range: 2025-10-15 to 2025-11-13
==================================================

[TEST 1] On-Time Rate
Status: OK
  On-Time Entries: 156
  Total Entries: 180
  Percentage: 86.67%

[TEST 2] Average Daily Hours
Status: OK
  Average Hours: 8.42 hrs
...
```

---

## 6. Setup & Installation Checklist

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- Bootstrap 5.3
- Chart.js (via CDN)

### Steps

1. **Apply Migrations**
   ```bash
   mysql -u root employee_dtr < docs/MIGRATE.sql
   mysql -u root employee_dtr < docs/views.sql
   ```

2. **Verify Files Exist**
   - `/admin/kpi_dashboard.php` ✓
   - `/admin/reports.php` ✓
   - `/api/kpis.php` ✓
   - `/api/kpi_timeseries.php` ✓
   - `/api/reports.php` ✓
   - `/print/record.php` ✓
   - `/print/monthly_timesheet.php` ✓
   - `/assets/css/print.css` ✓

3. **Test Access**
   - http://localhost/dtr-system/admin/kpi_dashboard.php
   - http://localhost/dtr-system/admin/reports.php
   - http://localhost/dtr-system/print/record.php?id=1

4. **Run Validation**
   ```bash
   php tests/validate_kpis.php
   ```

---

## 7. Troubleshooting

### KPI Dashboard Shows No Data
- **Cause:** No time records in the database for the selected date range
- **Fix:** Add test records or adjust date filters
- **Check:** Run `SELECT COUNT(*) FROM time_record;` in MySQL

### Charts Not Rendering
- **Cause:** Chart.js library not loaded or API endpoint returning error
- **Fix:** Open browser console (F12), check for JS errors and network failures
- **Check:** Verify `/api/kpi_timeseries.php?metric=on_time_rate&start_date=2025-11-01&end_date=2025-11-13` returns valid JSON

### CSV Export Empty
- **Cause:** No records match the selected filters
- **Fix:** Broaden date range or remove employee filter
- **Check:** Test preview first before exporting

### Printables Show Incorrect Data
- **Cause:** Record ID doesn't exist or timezone mismatch
- **Fix:** Verify record exists in database; check Asia/Manila timezone in config
- **Check:** `SELECT * FROM time_record WHERE record_id = ?;`

### Permission Denied on Print Pages
- **Cause:** User is not admin and not accessing own record
- **Fix:** Log in as admin or access own record
- **Check:** Session role and employee_id validation

---

## 8. Performance Tips

### For Large Datasets
- Use SQL views (`v_employee_daily_hours`, etc.) to pre-aggregate
- Add indexes (run `docs/views.sql`)
- Limit reports to monthly or weekly ranges
- Consider caching KPI endpoint responses (Redis/File)

### KPI Response Time
- Single employee KPI: ~100ms
- All employees aggregate: ~500ms
- Timeseries (30 days): ~300ms

---

## 9. Future Enhancements

- [ ] PDF export (server-side DOMPDF integration)
- [ ] Additional report types: Exceptions, Overtime, Payroll Export
- [ ] Email report scheduling
- [ ] Metric selector in KPI dashboard (switch between charts)
- [ ] Data export to Excel (.xlsx) format
- [ ] Audit trail / edit history
- [ ] Mobile-responsive printables

---

## 10. Support & FAQ

**Q: Can I export KPIs as PDF?**
A: Currently, use browser print (Ctrl+P) to save dashboard as PDF. Server-side PDF export is planned.

**Q: What's the oldest date I can query?**
A: Any date in your database. Performance depends on volume; for analysis, start with 1–12 months.

**Q: Can employees see their own KPIs?**
A: Currently only admins access the KPI dashboard. Employee-facing dashboard coming soon.

**Q: How often should I run the test suite?**
A: After major updates or database migrations to ensure data integrity.

**Q: Are timezones handled correctly?**
A: Yes, all dates/times use Asia/Manila timezone (configured in `config/timezone.php`).

---

**Last Updated:** November 13, 2025
**Version:** 1.0
**Author:** DTR System Development Team
