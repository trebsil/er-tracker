<?php require_once 'core/auth.php'; requireRole(['doctor', 'nurse']); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php expireStaleAlerts($pdo); ?>
<?php releaseStaleReservedBeds($pdo); ?>
<?php $availableBeds = getAvailableBedsOnly($pdo, $_SESSION['hospital_id']); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Ambulance Alerts</title>
</head>
<body>
	<p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong>
		(<?php echo htmlspecialchars($_SESSION['role']); ?>) |
		<a href="<?php echo $_SESSION['role'] === 'doctor' ? 'dashboardDoctor.php' : 'dashboardNurse.php'; ?>">&larr; Back to dashboard</a> |
		<a href="logout.php">Logout</a></p>
	<h1>Ambulance Alerts</h1>
	<?php flashMessage(); ?>

	<table border="1" cellpadding="8" cellspacing="0" style="margin-top: 20px;">
		<tr>
			<th>Ambulance</th>
			<th>Condition</th>
			<th>Priority</th>
			<th>ETA</th>
			<th>Equipment Needed</th>
			<th>Status</th>
			<th>Actions</th>
		</tr>
		<?php foreach (getAlertsByHospital($pdo, $_SESSION['hospital_id']) as $a) { ?>
		<tr>
			<td><?php echo htmlspecialchars($a['plate']); ?></td>
			<td><?php echo htmlspecialchars($a['patient_condition']); ?></td>
			<td><?php echo htmlspecialchars($a['priority_level'] ?? '-'); ?></td>
			<td><?php echo $a['eta']; ?></td>
			<td><?php echo htmlspecialchars($a['equipment_needed'] ?? ''); ?></td>
			<td><?php echo htmlspecialchars($a['status']); ?></td>
			<td>
				<?php if ($a['status'] === 'pending') { ?>
				<form action="core/handleForms.php" method="POST" style="display:inline;">
					<input type="hidden" name="alert_id" value="<?php echo $a['id']; ?>">
					<select name="bed_id">
						<?php foreach ($availableBeds as $b) { ?>
						<option value="<?php echo $b['id']; ?>">#<?php echo $b['id']; ?> - <?php echo htmlspecialchars($b['bed_type']); ?></option>
						<?php } ?>
					</select>
					<input type="submit" name="acceptAlertBtn" value="Accept">
				</form>
				<form action="core/handleForms.php" method="POST" style="display:inline;">
					<input type="hidden" name="alert_id" value="<?php echo $a['id']; ?>">
					<input type="text" name="response_reason" placeholder="Reason for diversion">
					<input type="submit" name="divertAlertBtn" value="Divert">
				</form>
				<?php } ?>
			</td>
		</tr>
		<?php } ?>
	</table>
</body>
</html>