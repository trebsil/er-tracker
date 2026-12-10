<?php require_once 'core/auth.php'; ?>
<?php if (isLoggedIn()) { header("Location: " . dashboardForRole($_SESSION['role'])); exit; } ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php $hospitals = getHospitalAvailability($pdo); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Real-Time ER &amp; Bed Capacity Tracker</title>
</head>
<body>
	<h1>Real-Time ER &amp; Bed Capacity Tracker</h1>
	<p><a href="login.php">Hospital Staff / Ambulance Crew Login</a></p>

	<h2>Hospital Availability</h2>
	<?php if (empty($hospitals)) { ?>
	<p>No hospitals are registered yet.</p>
	<?php } ?>
	<?php foreach ($hospitals as $h) { ?>
	<div class="container" style="border-style: solid; width: 60%; margin-top: 20px; padding: 10px;">
		<h3><?php echo htmlspecialchars($h['hospital_name']); ?>
			<?php if ($h['er_status'] === 'on_diversion') { ?> &mdash; <strong>ON DIVERSION</strong><?php } ?>
		</h3>
		<p><?php echo htmlspecialchars($h['address']); ?></p>
		<?php if ($h['is_stale']) { ?>
		<p><strong>Warning:</strong> this hospital's data has not been updated recently and may be outdated.</p>
		<?php } ?>
		<p>Last updated: <?php echo $h['last_updated_at'] ?? 'never'; ?></p>
		<ul>
			<li>ER beds available: <?php echo (int) $h['er_beds_available']; ?></li>
			<li>ICU beds available: <?php echo (int) $h['icu_beds_available']; ?></li>
			<li>General beds available: <?php echo (int) $h['general_beds_available']; ?></li>
			<li>Pediatric beds available: <?php echo (int) $h['pediatric_beds_available']; ?></li>
			<li>CT scan available: <?php echo $h['ct_scan_available'] > 0 ? 'Yes' : 'No'; ?></li>
		</ul>
	</div>
	<?php } ?>
</body>
</html>