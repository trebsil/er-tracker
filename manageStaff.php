<?php require_once 'core/auth.php'; requireRole('hospital_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Manage Staff</title>
</head>
<body>
	<p><a href="dashboardHospitalAdmin.php">&larr; Back to dashboard</a></p>
	<h1>Manage Staff</h1>
	<?php flashMessage(); ?>
	<p><a href="addStaff.php?role=doctor">Add Doctor</a> | <a href="addStaff.php?role=nurse">Add Nurse</a></p>

	<table border="1" cellpadding="8" cellspacing="0" style="margin-top: 20px;">
		<tr>
			<th>Name</th>
			<th>Role</th>
			<th>Email</th>
			<th>Details</th>
			<th>Status</th>
			<th>Actions</th>
		</tr>
		<?php foreach (getStaffByHospital($pdo, $_SESSION['hospital_id']) as $s) { ?>
		<tr>
			<td><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
			<td><?php echo htmlspecialchars($s['role']); ?></td>
			<td><?php echo htmlspecialchars($s['email']); ?></td>
			<td>
				<?php if ($s['role'] === 'doctor') { ?>
					<?php echo htmlspecialchars($s['specialty'] ?? ''); ?>
				<?php } else { ?>
					<?php echo htmlspecialchars(($s['time_in'] ?? '-') . ' to ' . ($s['time_out'] ?? '-')); ?>
				<?php } ?>
			</td>
			<td><?php echo htmlspecialchars($s['status']); ?></td>
			<td>
				<a href="editStaff.php?user_id=<?php echo $s['user_id']; ?>">Edit</a>
				<form action="core/handleForms.php" method="POST" style="display:inline;">
					<input type="hidden" name="user_id" value="<?php echo $s['user_id']; ?>">
					<?php if ($s['status'] === 'active') { ?>
					<input type="submit" name="suspendStaffBtn" value="Suspend">
					<?php } else { ?>
					<input type="submit" name="reactivateStaffBtn" value="Reactivate">
					<?php } ?>
				</form>
			</td>
		</tr>
		<?php } ?>
	</table>
</body>
</html>