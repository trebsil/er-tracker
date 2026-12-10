<?php require_once 'core/auth.php'; ?>
<?php if (isLoggedIn()) { header("Location: " . dashboardForRole($_SESSION['role'])); exit; } ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Login</title>
</head>
<body>
	<h1>Login</h1>
	<?php flashMessage(); ?>
	<form action="core/handleForms.php" method="POST">
		<p>
			<label for="email">Email</label>
			<input type="email" name="email" id="email">
		</p>
		<p>
			<label for="password">Password</label>
			<input type="password" name="password" id="password">
		</p>
		<p>
			<input type="submit" name="loginBtn" value="Login">
		</p>
	</form>
	<p><a href="index.php">&larr; Back to hospital search</a></p>
	<?php if (countSystemAdmins($pdo) === 0) { ?>
	<p>No system administrator exists yet. <a href="setupAdmin.php">Run first-time setup</a>.</p>
	<?php } ?>
</body>
</html>