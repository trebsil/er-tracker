<?php require_once 'core/auth.php'; requireRole('doctor'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>ER Doctor Dashboard</title>
</head>
<body>
	<p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong> (ER Doctor Dashboard) | <a href="logout.php">Logout</a></p>
	<h1>ER Doctor Dashboard</h1>
	<ul>
		<li><a href="patients.php">Patients</a> (register, set priority, assign beds, discharge/transfer)</li>
		<li><a href="bedStatus.php">Bed Status</a></li>
		<li><a href="equipmentStatus.php">Equipment Status</a></li>
		<li><a href="ambulanceAlerts.php">Ambulance Alerts</a></li>
		<li><a href="notifications.php">Notifications</a></li>
	</ul>
</body>
</html>