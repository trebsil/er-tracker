<?php require_once 'core/auth.php'; requireRole('hospital_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Manage Beds</title>
</head>
<body>
	<p><a href="dashboardHospitalAdmin.php">&larr; Back to dashboard</a></p>
	<h1>Manage Beds</h1>
	<?php flashMessage(); ?>

	<form action="core/handleForms.php" method="POST">
		<label for="bed_type">Add Bed - Type</label>
		<select name="bed_type" id="bed_type">
			<option value="er">ER</option>
			<option value="icu">ICU</option>
			<option value="general">General</option>
			<option value="pediatric">Pediatric</option>
		</select>
		<input type="submit" name="addBedBtn" value="Add Bed">
	</form>

	<table border="1" cellpadding="8" cellspacing="0" style="margin-top: 20px;">
		<tr>
			<th>ID</th>
			<th>Type</th>
			<th>Status</th>
			<th>Active?</th>
			<th>Last Updated</th>
			<th>Updated By</th>
			<th>Actions</th>
		</tr>
		<?php foreach (getBedsByHospital($pdo, $_SESSION['hospital_id']) as $b) { ?>
		<tr>
			<td><?php echo $b['id']; ?></td>
			<td><?php echo htmlspecialchars($b['bed_type']); ?></td>
			<td><?php echo htmlspecialchars($b['status']); ?></td>
			<td><?php echo $b['is_active'] ? 'Yes' : 'No'; ?></td>
			<td><?php echo $b['last_updated_at'] ?? 'never'; ?></td>
			<td><?php echo htmlspecialchars(trim(($b['updated_by_first'] ?? '') . ' ' . ($b['updated_by_last'] ?? '')) ?: 'unknown'); ?></td>
			<td>
				<a href="editBed.php?bed_id=<?php echo $b['id']; ?>">Edit</a>
				<form action="core/handleForms.php" method="POST" style="display:inline;">
					<input type="hidden" name="bed_id" value="<?php echo $b['id']; ?>">
					<?php if ($b['is_active']) { ?>
					<input type="submit" name="deactivateBedBtn" value="Deactivate">
					<?php } else { ?>
					<input type="submit" name="reactivateBedBtn" value="Reactivate">
					<?php } ?>
				</form>
			</td>
		</tr>
		<?php } ?>
	</table>
</body>
</html>