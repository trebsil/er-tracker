<?php require_once 'core/auth.php'; requireRole('nurse'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>ER Nurse Dashboard</title>
</head>
<body>
	<p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong> (ER Nurse Dashboard) | <a href="logout.php">Logout</a></p>
	<h1>ER Nurse Dashboard</h1>
	<ul>
		<li>Patient Intake (coming next)</li>
		<li>Bed Status (coming next)</li>
		<li>Equipment Status (coming next)</li>
		<li>Ambulance Alerts (coming next)</li>
	</ul>
</body>
</html>