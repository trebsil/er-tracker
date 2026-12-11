<?php require_once 'core/auth.php'; requireRole('system_admin'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Register Hospital</title>
</head>
<body>
	<p><a href="manageHospitals.php">&larr; Back to hospitals</a></p>
	<h1>Register a New Hospital</h1>
	<?php flashMessage(); ?>
	<p>This also creates the hospital's first Hospital Administrator account.</p>
	<form action="core/handleForms.php" method="POST">
		<h3>Hospital Details</h3>
		<p>
			<label for="hospital_name">Hospital Name</label>
			<input type="text" name="hospital_name" id="hospital_name">
		</p>
		<p>
			<label for="address">Address</label>
			<input type="text" name="address" id="address">
		</p>
		<p>
			<label for="latitude">Latitude</label>
			<input type="text" name="latitude" id="latitude" placeholder="e.g. 14.325900">
		</p>
		<p>
			<label for="longitude">Longitude</label>
			<input type="text" name="longitude" id="longitude" placeholder="e.g. 120.970600">
		</p>
		<p>
			<label for="contact_number">Contact Number</label>
			<input type="text" name="contact_number" id="contact_number">
		</p>
		<p>
			<label for="hospital_email">Hospital Email</label>
			<input type="email" name="hospital_email" id="hospital_email">
		</p>

		<h3>First Hospital Administrator</h3>
		<p>
			<label for="admin_first_name">First Name</label>
			<input type="text" name="admin_first_name" id="admin_first_name">
		</p>
		<p>
			<label for="admin_last_name">Last Name</label>
			<input type="text" name="admin_last_name" id="admin_last_name">
		</p>
		<p>
			<label for="admin_email">Email (this is their login)</label>
			<input type="email" name="admin_email" id="admin_email">
		</p>
		<p>
			<label for="admin_password">Password</label>
			<input type="password" name="admin_password" id="admin_password">
		</p>
		<p>
			<label for="admin_confirm_password">Confirm Password</label>
			<input type="password" name="admin_confirm_password" id="admin_confirm_password">
		</p>
		<p>
			<input type="submit" name="registerHospitalBtn" value="Register Hospital">
		</p>
	</form>
</body>
</html>