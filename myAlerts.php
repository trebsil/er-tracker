<?php require_once 'core/auth.php'; requireRole('ambulance_crew'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php expireStaleAlerts($pdo); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>My Alerts</title>
</head>
<body>
	<p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong> |
		<a href="dashboardAmbulance.php">&larr; Back to dashboard</a> | <a href="logout.php">Logout</a></p>
	<h1>My Alerts</h1>
	<?php flashMessage(); ?>

	<table border="1" cellpadding="8" cellspacing="0" style="margin-top: 20px;">
		<tr>
			<th>Hospital</th>
			<th>Condition</th>
			<th>ETA</th>
			<th>Status</th>
			<th>Response Reason</th>
			<th>Actions</th>
		</tr>
		<?php foreach (getAlertsByAmbulance($pdo, $_SESSION['ambulance_id']) as $a) { ?>
		<tr>
			<td><?php echo htmlspecialchars($a['hospital_name']); ?></td>
			<td><?php echo htmlspecialchars($a['patient_condition']); ?></td>
			<td><?php echo $a['eta']; ?></td>
			<td><?php echo htmlspecialchars($a['status']); ?></td>
			<td><?php echo htmlspecialchars($a['response_reason'] ?? ''); ?></td>
			<td>
				<?php if ($a['status'] === 'accepted') { ?>
				<form action="core/handleForms.php" method="POST" style="display:inline;">
					<input type="hidden" name="alert_id" value="<?php echo $a['id']; ?>">
					<select name="trip_status">
						<option value="en_route">En Route</option>
						<option value="arrived">Arrived</option>
						<option value="cancelled">Cancelled</option>
					</select>
					<input type="submit" name="tripStatusBtn" value="Update">
				</form>
				<?php } ?>
			</td>
		</tr>
		<?php } ?>
	</table>
</body>
</html>