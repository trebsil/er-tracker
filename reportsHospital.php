<?php require_once 'core/auth.php'; requireRole('hospital_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php
$hospitalId = $_SESSION['hospital_id'];
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$start = $startDate . ' 00:00:00';
$end = $endDate . ' 23:59:59';

$occupancy = getBedOccupancyReport($pdo, $hospitalId, $start, $end);
$turnaround = getBedTurnaroundReport($pdo, $hospitalId, $start, $end);
$alerts = getAlertCountsReport($pdo, $hospitalId, $start, $end);
$downtime = getEquipmentDowntimeReport($pdo, $hospitalId, $start, $end);

// ---- CSV export: must run before any HTML is printed ----
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="hospital_report_' . $startDate . '_to_' . $endDate . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Hospital Report', $startDate . ' to ' . $endDate]);
    fputcsv($out, []);
    fputcsv($out, ['Bed Occupancy']);
    fputcsv($out, ['Bed Type', 'Bed Count', 'Occupancy %']);
    foreach ($occupancy as $row) {
        fputcsv($out, [$row['bed_type'], $row['bed_count'], $row['occupancy_pct']]);
    }
    fputcsv($out, []);
    fputcsv($out, ['Bed Turnaround Time']);
    fputcsv($out, ['Completed Turnarounds', 'Average Minutes']);
    fputcsv($out, [$turnaround['sample_count'], round($turnaround['avg_minutes'] ?? 0, 1)]);
    fputcsv($out, []);
    fputcsv($out, ['Ambulance Alerts']);
    fputcsv($out, ['Status', 'Count']);
    foreach ($alerts as $status => $count) {
        fputcsv($out, [$status, $count]);
    }
    fputcsv($out, []);
    fputcsv($out, ['Equipment Downtime']);
    fputcsv($out, ['Equipment', 'Downtime Minutes']);
    foreach ($downtime as $row) {
        fputcsv($out, [$row['equipment_name'], $row['downtime_minutes']]);
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Hospital Report</title>
	<style>
		@media print {
			.no-print { display: none; }
		}
	</style>
</head>
<body>
	<div class="no-print">
		<p><a href="dashboardHospitalAdmin.php">&larr; Back to dashboard</a></p>
		<form method="GET">
			<label for="start_date">From</label>
			<input type="date" name="start_date" id="start_date" value="<?php echo htmlspecialchars($startDate); ?>">
			<label for="end_date">To</label>
			<input type="date" name="end_date" id="end_date" value="<?php echo htmlspecialchars($endDate); ?>">
			<input type="submit" value="Run Report">
		</form>
		<p>
			<a href="?start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>&export=csv">Export as CSV</a>
			&nbsp;|&nbsp;
			<button type="button" onclick="window.print()">Print / Save as PDF</button>
		</p>
	</div>

	<h1>Hospital Report</h1>
	<p><?php echo htmlspecialchars($startDate); ?> to <?php echo htmlspecialchars($endDate); ?></p>

	<h3>Average Bed Occupancy</h3>
	<table border="1" cellpadding="8" cellspacing="0">
		<tr><th>Bed Type</th><th>Bed Count</th><th>Occupancy %</th></tr>
		<?php foreach ($occupancy as $row) { ?>
		<tr>
			<td><?php echo htmlspecialchars($row['bed_type']); ?></td>
			<td><?php echo $row['bed_count']; ?></td>
			<td><?php echo $row['occupancy_pct']; ?>%</td>
		</tr>
		<?php } ?>
	</table>

	<h3>Bed Turnaround Time</h3>
	<p>Based on <?php echo $turnaround['sample_count']; ?> completed turnarounds (Cleaning &rarr; Available) in this period.</p>
	<p>Average: <?php echo round($turnaround['avg_minutes'] ?? 0, 1); ?> minutes</p>

	<h3>Ambulance Alerts</h3>
	<table border="1" cellpadding="8" cellspacing="0">
		<tr><th>Status</th><th>Count</th></tr>
		<?php foreach ($alerts as $status => $count) { ?>
		<tr><td><?php echo htmlspecialchars($status); ?></td><td><?php echo $count; ?></td></tr>
		<?php } ?>
	</table>

	<h3>Equipment Downtime</h3>
	<table border="1" cellpadding="8" cellspacing="0">
		<tr><th>Equipment</th><th>Downtime (minutes)</th></tr>
		<?php foreach ($downtime as $row) { ?>
		<tr><td><?php echo htmlspecialchars($row['equipment_name']); ?></td><td><?php echo $row['downtime_minutes']; ?></td></tr>
		<?php } ?>
		<?php if (empty($downtime)) { ?>
		<tr><td colspan="2">No out-of-service periods in this range.</td></tr>
		<?php } ?>
	</table>
</body>
</html>