<?php require_once 'core/auth.php'; requireRole(['doctor', 'nurse']); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Equipment Status</title>
</head>
<body>
	<p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong>
		(<?php echo htmlspecialchars($_SESSION['role']); ?>) |
		<a href="<?php echo $_SESSION['role'] === 'doctor' ? 'dashboardDoctor.php' : 'dashboardNurse.php'; ?>">&larr; Back to dashboard</a> |
		<a href="logout.php">Logout</a></p>
	<h1>Equipment Status</h1>
	<?php flashMessage(); ?>

	<table border="1" cellpadding="8" cellspacing="0" style="margin-top: 20px;">
		<tr>
			<th>Name</th>
			<th>Type</th>
			<th>Location</th>
			<th>Status</th>
			<th>Last Updated</th>
			<th>Change To</th>
		</tr>
		<?php foreach (getEquipmentByHospital($pdo, $_SESSION['hospital_id']) as $e) { ?>
		<tr>
			<td><?php echo htmlspecialchars($e['equipment_name']); ?></td>
			<td><?php echo htmlspecialchars($e['equipment_type']); ?></td>
			<td><?php echo htmlspecialchars($e['location'] ?? ''); ?></td>
			<td><?php echo htmlspecialchars($e['status']); ?></td>
			<td><?php echo $e['last_updated_at'] ?? 'never'; ?></td>
			<td>
				<form action="core/handleForms.php" method="POST">
					<input type="hidden" name="equipment_id" value="<?php echo $e['id']; ?>">
					<select name="status">
						<?php foreach (['available', 'in_use', 'under_maintenance', 'out_of_service'] as $status) { ?>
						<option value="<?php echo $status; ?>" <?php echo $e['status'] === $status ? 'selected' : ''; ?>><?php echo ucwords(str_replace('_', ' ', $status)); ?></option>
						<?php } ?>
					</select>
					<input type="submit" name="setEquipmentStatusBtn" value="Update">
				</form>
			</td>
		</tr>
		<?php } ?>
	</table>
</body>
</html>