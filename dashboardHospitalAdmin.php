<?php require_once 'core/auth.php'; requireRole('hospital_admin'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Hospital Administrator Dashboard</title>
</head>
<body>
	<p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong> (Hospital Administrator Dashboard) | <a href="logout.php">Logout</a></p>
	<h1>Hospital Administrator Dashboard</h1>
	<ul>
		<li><a href="manageStaff.php">Manage Staff Accounts</a></li>
		<li><a href="manageBeds.php">Manage Beds</a></li>
		<li><a href="manageEquipment.php">Manage Equipment</a></li>
		<li><a href="hospitalDetails.php">Hospital Details &amp; ER Status</a></li>
		<li><a href="reportsHospital.php">Hospital Reports</a></li>
		<li><a href="notifications.php">Notifications</a></li>
	</ul>
</body>
</html>