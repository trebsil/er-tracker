<?php require_once 'core/auth.php'; requireRole(['doctor', 'nurse']); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Bed Status</title>
</head>
<body>
	<p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong>
		(<?php echo htmlspecialchars($_SESSION['role']); ?>) |
		<a href="<?php echo $_SESSION['role'] === 'doctor' ? 'dashboardDoctor.php' : 'dashboardNurse.php'; ?>">&larr; Back to dashboard</a> |
		<a href="logout.php">Logout</a></p>
	<h1>Bed Status</h1>
	<?php flashMessage(); ?>
	<p>Assigning a patient to a bed (on the Patients page) sets it to Occupied automatically. Use this page for manual changes - for example, marking a bed Cleaning as Available again, or taking one Out of Service.</p>

	<table border="1" cellpadding="8" cellspacing="0" style="margin-top: 20px;">
		<tr>
			<th>ID</th>
			<th>Type</th>
			<th>Status</th>
			<th>Last Updated</th>
			<th>Change To</th>
		</tr>
		<?php foreach (getBedsByHospital($pdo, $_SESSION['hospital_id']) as $b) { ?>
		<?php if (!$b['is_active']) { continue; } ?>
		<tr>
			<td><?php echo $b['id']; ?></td>
			<td><?php echo htmlspecialchars($b['bed_type']); ?></td>
			<td><?php echo htmlspecialchars($b['status']); ?></td>
			<td><?php echo $b['last_updated_at'] ?? 'never'; ?></td>
			<td>
				<form action="core/handleForms.php" method="POST">
					<input type="hidden" name="bed_id" value="<?php echo $b['id']; ?>">
					<select name="status">
						<?php foreach (['available', 'reserved', 'cleaning', 'out_of_service'] as $status) { ?>
						<option value="<?php echo $status; ?>" <?php echo $b['status'] === $status ? 'selected' : ''; ?>><?php echo ucwords(str_replace('_', ' ', $status)); ?></option>
						<?php } ?>
					</select>
					<input type="submit" name="setBedStatusBtn" value="Update">
				</form>
			</td>
		</tr>
		<?php } ?>
	</table>
</body>
</html>