<?php require_once 'core/auth.php'; requireRole('hospital_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Manage Equipment</title>
</head>
<body>
	<p><a href="dashboardHospitalAdmin.php">&larr; Back to dashboard</a></p>
	<h1>Manage Equipment</h1>
	<?php flashMessage(); ?>

	<form action="core/handleForms.php" method="POST">
		<p>
			<label for="equipment_name">Name</label>
			<input type="text" name="equipment_name" id="equipment_name">
		</p>
		<p>
			<label for="equipment_type">Type</label>
			<input type="text" name="equipment_type" id="equipment_type" placeholder="e.g. CT scan, X-ray, ventilator">
		</p>
		<p>
			<label for="location">Location</label>
			<input type="text" name="location" id="location">
			<input type="submit" name="addEquipmentBtn" value="Add Equipment">
		</p>
	</form>

	<table border="1" cellpadding="8" cellspacing="0" style="margin-top: 20px;">
		<tr>
			<th>Name</th>
			<th>Type</th>
			<th>Location</th>
			<th>Status</th>
			<th>Last Updated</th>
			<th>Updated By</th>
			<th>Actions</th>
		</tr>
		<?php foreach (getEquipmentByHospital($pdo, $_SESSION['hospital_id']) as $e) { ?>
		<tr>
			<td><?php echo htmlspecialchars($e['equipment_name']); ?></td>
			<td><?php echo htmlspecialchars($e['equipment_type']); ?></td>
			<td><?php echo htmlspecialchars($e['location'] ?? ''); ?></td>
			<td><?php echo htmlspecialchars($e['status']); ?></td>
			<td><?php echo $e['last_updated_at'] ?? 'never'; ?></td>
			<td><?php echo htmlspecialchars(trim(($e['updated_by_first'] ?? '') . ' ' . ($e['updated_by_last'] ?? '')) ?: 'unknown'); ?></td>
			<td><a href="editEquipment.php?equipment_id=<?php echo $e['id']; ?>">Edit</a></td>
		</tr>
		<?php } ?>
	</table>
</body>
</html>