<?php require_once 'core/auth.php'; requireRole('hospital_admin'); ?>
<?php $role = ($_GET['role'] ?? '') === 'nurse' ? 'nurse' : 'doctor'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Add <?php echo $role === 'doctor' ? 'Doctor' : 'Nurse'; ?></title>
</head>
<body>
	<p><a href="manageStaff.php">&larr; Back to staff</a></p>
	<h1>Add <?php echo $role === 'doctor' ? 'Doctor' : 'Nurse'; ?></h1>
	<?php flashMessage(); ?>
	<form action="core/handleForms.php" method="POST">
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
		<?php if ($role === 'doctor') { ?>
		<p>
			<label for="specialty">Specialty</label>
			<input type="text" name="specialty" id="specialty">
		</p>
		<p>
			<label for="contact_number">Contact Number</label>
			<input type="text" name="contact_number" id="contact_number">
		</p>
		<p>
			<input type="submit" name="addDoctorBtn" value="Add Doctor">
		</p>
		<?php } else { ?>
		<p>
			<label for="time_in">Time In</label>
			<input type="time" name="time_in" id="time_in">
		</p>
		<p>
			<label for="time_out">Time Out</label>
			<input type="time" name="time_out" id="time_out">
		</p>
		<p>
			<input type="submit" name="addNurseBtn" value="Add Nurse">
		</p>
		<?php } ?>
	</form>
</body>
</html>