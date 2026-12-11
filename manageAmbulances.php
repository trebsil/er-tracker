<?php require_once 'core/auth.php'; requireRole('system_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Manage Ambulances</title>
</head>
<body>
	<p><a href="dashboardSystemAdmin.php">&larr; Back to dashboard</a></p>
	<h1>Manage Ambulances</h1>
	<?php flashMessage(); ?>

	<form action="core/handleForms.php" method="POST">
		<label for="plate">Register New Ambulance - Plate Number</label>
		<input type="text" name="plate" id="plate">
		<input type="submit" name="registerAmbulanceBtn" value="Register Ambulance">
	</form>

	<table border="1" cellpadding="8" cellspacing="0" style="margin-top: 20px;">
		<tr>
			<th>Plate</th>
			<th>Status</th>
			<th>Crew Account</th>
			<th>Actions</th>
		</tr>
		<?php foreach (getAllAmbulances($pdo) as $a) { ?>
		<tr>
			<td><?php echo htmlspecialchars($a['plate']); ?></td>
			<td><?php echo htmlspecialchars($a['status']); ?></td>
			<td>
				<?php if ($a['crew_first_name']) { ?>
					<?php echo htmlspecialchars($a['crew_first_name'] . ' ' . $a['crew_last_name']); ?>
				<?php } else { ?>
					No crew account yet
				<?php } ?>
			</td>
			<td>
				<?php if (!$a['crew_first_name']) { ?>
				<a href="addAmbulanceCrew.php?ambulance_id=<?php echo $a['id']; ?>">Create Crew Account</a>
				<?php } ?>
			</td>
		</tr>
		<?php } ?>
	</table>
</body>
</html>