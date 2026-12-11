<?php require_once 'core/auth.php'; requireRole('ambulance_crew'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php $hospitals = getHospitalAvailability($pdo); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Search Hospitals</title>
</head>
<body>
	<p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong> |
		<a href="dashboardAmbulance.php">&larr; Back to dashboard</a> | <a href="logout.php">Logout</a></p>
	<h1>Search Hospitals</h1>
	<?php foreach ($hospitals as $h) { ?>
	<div class="container" style="border-style: solid; width: 60%; margin-top: 20px; padding: 10px;">
		<h3><?php echo htmlspecialchars($h['hospital_name']); ?>
			<?php if ($h['er_status'] === 'on_diversion') { ?> &mdash; <strong>ON DIVERSION</strong><?php } ?>
		</h3>
		<p><?php echo htmlspecialchars($h['address']); ?></p>
		<?php if ($h['is_stale']) { ?>
		<p><strong>Warning:</strong> this hospital's data may be outdated.</p>
		<?php } ?>
		<ul>
			<li>ER beds available: <?php echo (int) $h['er_beds_available']; ?></li>
			<li>ICU beds available: <?php echo (int) $h['icu_beds_available']; ?></li>
			<li>General beds available: <?php echo (int) $h['general_beds_available']; ?></li>
			<li>Pediatric beds available: <?php echo (int) $h['pediatric_beds_available']; ?></li>
			<li>CT scan available: <?php echo $h['ct_scan_available'] > 0 ? 'Yes' : 'No'; ?></li>
		</ul>
		<p><a href="sendAlert.php?hospital_id=<?php echo $h['id']; ?>">Send Pre-Arrival Alert</a></p>
	</div>
	<?php } ?>
</body>
</html>