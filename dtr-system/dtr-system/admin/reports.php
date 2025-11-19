<?php
session_start();
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireAdminLogin();

$startDate = $_GET['start_date'] ?? date('Y-m-d');
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$employeeId = $_GET['employee_id'] ?? '';

$empStmt = $conn->query("SELECT employee_id, CONCAT(first_name,' ',last_name) as name FROM employee WHERE is_active = 1 ORDER BY first_name");
$employees = $empStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reports - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
<?php require_once '../includes/header.php'; ?>
<div class="container mt-4">
    <div class="d-flex justify-content-between mb-3">
        <h3>Reports</h3>
        <a href="dashboard.php" class="btn btn-secondary">← Dashboard</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form id="reportFilters" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($startDate); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($endDate); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Employee</label>
                    <select name="employee_id" class="form-select">
                        <option value="">All Employees</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?php echo $emp['employee_id']; ?>" <?php echo $employeeId == $emp['employee_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($emp['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="button" id="previewBtn" class="btn btn-primary">Preview</button>
                    <button type="button" id="exportBtn" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#exportModal">Export</button>
                </div>
            </form>
        </div>
    </div>

    <div id="previewArea">
        <div class="alert alert-info">Click Preview to load a sample of the report (first 200 rows).</div>
    </div>
</div>

<script>
document.getElementById('previewBtn').addEventListener('click', function() {
    var form = document.getElementById('reportFilters');
    var data = new FormData(form);
    var params = new URLSearchParams();
    for (const pair of data.entries()) params.append(pair[0], pair[1]);
    params.append('action','preview_daily');

    fetch('../api/reports.php?' + params.toString())
        .then(r => r.json())
        .then(json => {
            var area = document.getElementById('previewArea');
            if (!json.success) {
                area.innerHTML = '<div class="alert alert-danger">' + (json.message || 'Error') + '</div>';
                return;
            }
            var rows = json.rows;
            if (!rows || rows.length === 0) {
                area.innerHTML = '<div class="alert alert-info">No records found for the selected filters.</div>';
                return;
            }

            var html = '<div class="table-responsive"><table class="table table-sm table-hover"><thead><tr>' +
                '<th>Date</th><th>Employee</th>' +
                '<th>AM In</th><th>AM In Status</th><th>AM Out</th><th>AM Out Status</th>' +
                '<th>PM In</th><th>PM In Status</th><th>PM Out</th><th>PM Out Status</th>' +
                '<th>Actions</th></tr></thead><tbody>';
            rows.forEach(function(r){
                html += '<tr>'+
                    '<td>' + (r.work_date||'') + '</td>'+
                    '<td>' + (r.first_name+' '+r.last_name) + '</td>'+
                    '<td>' + (r.clock_in_am||'') + '</td>'+
                    '<td>' + (r.am_in_status||'') + '</td>'+
                    '<td>' + (r.clock_out_am||'') + '</td>'+
                    '<td>' + (r.am_out_status||'') + '</td>'+
                    '<td>' + (r.clock_in_pm||'') + '</td>'+
                    '<td>' + (r.pm_in_status||'') + '</td>'+
                    '<td>' + (r.clock_out_pm||'') + '</td>'+
                    '<td>' + (r.pm_out_status||'') + '</td>'+
                    '<td><a class="btn btn-sm btn-outline-secondary" href="../print/record.php?id='+r.record_id+'" target="_blank">Print</a></td>'+
                    '</tr>';
            });
            html += '</tbody></table></div>';
            area.innerHTML = html;
        })
        .catch(err => {
            document.getElementById('previewArea').innerHTML = '<div class="alert alert-danger">'+err+'</div>';
        });
});
</script>

<!-- Export Modal -->
<div class="modal fade" id="exportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Export Report</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Choose export format</label>
                    <div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="exportFormat" id="exportCsv" value="csv" checked>
                            <label class="form-check-label" for="exportCsv">CSV (Excel compatible)</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="exportFormat" id="exportPdf" value="pdf">
                            <label class="form-check-label" for="exportPdf">PDF (opens print preview)</label>
                        </div>
                    </div>
                </div>
                <div class="form-text text-muted">PDF will open a print-friendly preview where you can save as PDF from your browser.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="confirmExport" class="btn btn-primary">Export</button>
            </div>
        </div>
    </div>
</div>

<script>
// Handle modal export confirm
document.getElementById('confirmExport').addEventListener('click', function(){
        var format = document.querySelector('input[name="exportFormat"]:checked').value;
        var form = document.getElementById('reportFilters');
        var data = new FormData(form);
        var params = new URLSearchParams();
        for (const pair of data.entries()) params.append(pair[0], pair[1]);

        if (format === 'csv') {
                params.append('action','export_daily');
                var url = '../api/reports.php?' + params.toString();
                window.open(url, '_blank');
        } else if (format === 'pdf') {
                // open print-friendly page that will call window.print()
                var url = '../print/reports_print.php?' + params.toString();
                window.open(url, '_blank');
        }

        // close modal
        var modalEl = document.getElementById('exportModal');
        var modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>