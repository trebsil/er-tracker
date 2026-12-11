<?php require_once 'core/auth.php'; ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>First-Time Setup</title>
</head>
<body>
	<h1>First-Time Setup</h1>
	<?php flashMessage(); ?>
	<?php if (countSystemAdmins($pdo) > 0) { ?>
	<p>Setup has already been completed. <a href="login.php">Go to login</a>.</p>
	<?php } else { ?>
	<p>This page creates the platform's first System Administrator account. It only works once.</p>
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
			<label for="email">Email</label>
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
			<input type="submit" name="setupAdminBtn" value="Create System Administrator">
		</p>
	</form>
	<?php } ?>
</body>
</html>