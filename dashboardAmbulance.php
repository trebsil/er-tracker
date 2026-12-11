<?php require_once 'core/auth.php'; requireRole('ambulance_crew'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Ambulance Crew Dashboard</title>
</head>
<body>
	<p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong> (Ambulance Crew Dashboard) | <a href="logout.php">Logout</a></p>
	<h1>Ambulance Crew Dashboard</h1>
	<ul>
		<li><a href="searchHospitals.php">Search Hospitals &amp; Send Pre-Arrival Alert</a></li>
		<li><a href="myAlerts.php">My Alerts &amp; Trip Status</a></li>
		<li><a href="notifications.php">Notifications</a></li>
	</ul>
</body>
</html>