<?php require_once 'core/auth.php'; requireRole('system_admin'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>System Administrator Dashboard</title>
</head>
<body>
	<p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong> (System Administrator Dashboard) | <a href="logout.php">Logout</a></p>
	<h1>System Administrator Dashboard</h1>
	<ul>
		<li><a href="manageHospitals.php">Manage Hospitals</a> (register hospitals, create their first admin, suspend/reactivate)</li>
		<li><a href="manageAmbulances.php">Manage Ambulances &amp; Crew Accounts</a></li>
		<li><a href="reportsPlatform.php">Platform-Wide Reports</a></li>
		<li><a href="notifications.php">Notifications</a></li>
	</ul>
</body>
</html>