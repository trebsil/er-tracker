<?php require_once 'core/auth.php'; requireRole('hospital_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php $hospital = getHospitalByID($pdo, $_SESSION['hospital_id']); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Hospital Details</title>
</head>
<body>
	<p><a href="dashboardHospitalAdmin.php">&larr; Back to dashboard</a></p>
	<h1><?php echo htmlspecialchars($hospital['hospital_name']); ?></h1>
	<?php flashMessage(); ?>

	<h3>ER Status</h3>
	<form action="core/handleForms.php" method="POST">
		<select name="er_status">
			<option value="open" <?php echo $hospital['er_status'] === 'open' ? 'selected' : ''; ?>>Open</option>
			<option value="on_diversion" <?php echo $hospital['er_status'] === 'on_diversion' ? 'selected' : ''; ?>>On Diversion</option>
		</select>
		<input type="submit" name="updateERStatusBtn" value="Update ER Status">
	</form>

	<h3>Contact Details</h3>
	<form action="core/handleForms.php" method="POST">
		<p>
			<label for="address">Address</label>
			<input type="text" name="address" id="address" value="<?php echo htmlspecialchars($hospital['address']); ?>">
		</p>
		<p>
			<label for="contact_number">Contact Number</label>
			<input type="text" name="contact_number" id="contact_number" value="<?php echo htmlspecialchars($hospital['contact_number'] ?? ''); ?>">
		</p>
		<p>
			<label for="hospital_email">Email</label>
			<input type="email" name="hospital_email" id="hospital_email" value="<?php echo htmlspecialchars($hospital['email'] ?? ''); ?>">
		</p>
		<p>
			<input type="submit" name="updateHospitalDetailsBtn" value="Save Details">
		</p>
	</form>
	<p><em>Note: location (latitude/longitude) was set by the System Administrator at registration and isn't editable here.</em></p>
</body>
</html>