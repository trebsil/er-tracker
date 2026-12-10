<?php require_once 'core/auth.php'; requireRole('system_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$start = $startDate . ' 00:00:00';
$end = $endDate . ' 23:59:59';

$activeHospitals = getActiveHospitalCount($pdo);
$updateActivity = getHospitalUpdateActivity($pdo, $start, $end);
$alerts = getAlertCountsReport($pdo, null, $start, $end);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="platform_report_' . $startDate . '_to_' . $endDate . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Platform Report', $startDate . ' to ' . $endDate]);
    fputcsv($out, []);
    fputcsv($out, ['Active Hospitals', $activeHospitals]);
    fputcsv($out, []);
    fputcsv($out, ['Hospital Data Update Activity (bed + equipment status changes logged in range)']);
    fputcsv($out, ['Hospital', 'Update Count']);
    foreach ($updateActivity as $row) {
        fputcsv($out, [$row['hospital_name'], $row['update_count']]);
    }
    fputcsv($out, []);
    fputcsv($out, ['Ambulance Alerts (platform-wide)']);
    fputcsv($out, ['Status', 'Count']);
    foreach ($alerts as $status => $count) {
        fputcsv($out, [$status, $count]);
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
	<title>Platform Report</title>
	<style>
		@media print {
			.no-print { display: none; }
		}
	</style>
</head>
<body>
	<div class="no-print">
		<p><a href="dashboardSystemAdmin.php">&larr; Back to dashboard</a></p>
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

	<h1>Platform Report</h1>
	<p><?php echo htmlspecialchars($startDate); ?> to <?php echo htmlspecialchars($endDate); ?></p>

	<h3>Active Hospitals</h3>
	<p><?php echo $activeHospitals; ?></p>

	<h3>Hospital Data Update Activity</h3>
	<p><em>Measured as the number of bed and equipment status changes logged for each hospital in this period - a proxy for how often that hospital is keeping its data current, since individual update timestamps aren't kept in a separate history.</em></p>
	<table border="1" cellpadding="8" cellspacing="0">
		<tr><th>Hospital</th><th>Update Count</th></tr>
		<?php foreach ($updateActivity as $row) { ?>
		<tr><td><?php echo htmlspecialchars($row['hospital_name']); ?></td><td><?php echo $row['update_count']; ?></td></tr>
		<?php } ?>
	</table>

	<h3>Ambulance Alerts (Platform-Wide)</h3>
	<table border="1" cellpadding="8" cellspacing="0">
		<tr><th>Status</th><th>Count</th></tr>
		<?php foreach ($alerts as $status => $count) { ?>
		<tr><td><?php echo htmlspecialchars($status); ?></td><td><?php echo $count; ?></td></tr>
		<?php } ?>
	</table>
</body>
</html>