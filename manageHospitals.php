<?php require_once 'core/auth.php'; requireRole('system_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Manage Hospitals</title>
</head>
<body>
	<p><a href="dashboardSystemAdmin.php">&larr; Back to dashboard</a></p>
	<h1>Manage Hospitals</h1>
	<?php flashMessage(); ?>
	<p><a href="addHospital.php">Register a New Hospital</a></p>

	<table border="1" cellpadding="8" cellspacing="0" style="margin-top: 20px;">
		<tr>
			<th>Name</th>
			<th>Address</th>
			<th>ER Status</th>
			<th>Suspended?</th>
			<th>Last Updated</th>
			<th>Actions</th>
		</tr>
		<?php foreach (getAllHospitals($pdo) as $h) { ?>
		<tr>
			<td><?php echo htmlspecialchars($h['hospital_name']); ?></td>
			<td><?php echo htmlspecialchars($h['address']); ?></td>
			<td><?php echo htmlspecialchars($h['er_status']); ?></td>
			<td><?php echo $h['is_suspended'] ? 'Yes' : 'No'; ?></td>
			<td><?php echo $h['last_updated_at'] ?? 'never'; ?></td>
			<td>
				<form action="core/handleForms.php" method="POST" style="display:inline;">
					<input type="hidden" name="hospital_id" value="<?php echo $h['id']; ?>">
					<?php if ($h['is_suspended']) { ?>
					<input type="submit" name="reactivateHospitalBtn" value="Reactivate">
					<?php } else { ?>
					<input type="submit" name="suspendHospitalBtn" value="Suspend">
					<?php } ?>
				</form>
			</td>
		</tr>
		<?php } ?>
	</table>
</body>
</html>