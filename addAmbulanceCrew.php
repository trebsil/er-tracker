<?php require_once 'core/auth.php'; requireRole('system_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php $ambulance = isset($_GET['ambulance_id']) ? getAmbulanceByID($pdo, $_GET['ambulance_id']) : false; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Create Ambulance Crew Account</title>
</head>
<body>
	<p><a href="manageAmbulances.php">&larr; Back to ambulances</a></p>
	<?php if ($ambulance) { ?>
	<h1>Create Crew Account for <?php echo htmlspecialchars($ambulance['plate']); ?></h1>
	<?php flashMessage(); ?>
	<form action="core/handleForms.php" method="POST">
		<input type="hidden" name="ambulance_id" value="<?php echo $ambulance['id']; ?>">
		<p>
			<label for="first_name">First Name</label>
			<input type="text" name="first_name" id="first_name">
		</p>
		<p>
			<label for="last_name">Last Name</label>
			<input type="text" name="last_name" id="last_name">
		</p>
		<p>
			<label for="email">Email (login)</label>
			<input type="email" name="email" id="email">
		</p>
		<p>
			<label for="password">Password</label>
			<input type="password" name="password" id="password">
		</p>
		<p>
			<label for="confirm_password">Confirm Password</label>
			<input type="password" name="confirm_password" id="confirm_password">
		</p>
		<p>
			<input type="submit" name="createCrewBtn" value="Create Crew Account">
		</p>
	</form>
	<?php } else { ?>
	<p>Ambulance not found.</p>
	<?php } ?>
</body>
</html>