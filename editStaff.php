<?php require_once 'core/auth.php'; requireRole('hospital_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php
$staff = isset($_GET['user_id']) ? getStaffByID($pdo, $_GET['user_id']) : false;
if ($staff && $staff['hospital_id'] != $_SESSION['hospital_id']) { $staff = false; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Edit Staff</title>
</head>
<body>
	<p><a href="manageStaff.php">&larr; Back to staff</a></p>
	<?php if ($staff) { ?>
	<h1>Edit <?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?></h1>
	<?php flashMessage(); ?>
	<form action="core/handleForms.php" method="POST">
		<input type="hidden" name="user_id" value="<?php echo $staff['user_id']; ?>">
		<p>
			<label for="first_name">First Name</label>
			<input type="text" name="first_name" id="first_name" value="<?php echo htmlspecialchars($staff['first_name']); ?>">
		</p>
		<p>
			<label for="last_name">Last Name</label>
			<input type="text" name="last_name" id="last_name" value="<?php echo htmlspecialchars($staff['last_name']); ?>">
		</p>
		<p>
			<label for="email">Email</label>
			<input type="email" name="email" id="email" value="<?php echo htmlspecialchars($staff['email']); ?>">
		</p>
		<?php if ($staff['role'] === 'doctor') { ?>
		<p>
			<label for="specialty">Specialty</label>
			<input type="text" name="specialty" id="specialty" value="<?php echo htmlspecialchars($staff['specialty'] ?? ''); ?>">
		</p>
		<p>
			<label for="contact_number">Contact Number</label>
			<input type="text" name="contact_number" id="contact_number" value="<?php echo htmlspecialchars($staff['doctor_contact'] ?? ''); ?>">
		</p>
		<?php } else { ?>
		<p>
			<label for="time_in">Time In</label>
			<input type="time" name="time_in" id="time_in" value="<?php echo htmlspecialchars($staff['time_in'] ?? ''); ?>">
		</p>
		<p>
			<label for="time_out">Time Out</label>
			<input type="time" name="time_out" id="time_out" value="<?php echo htmlspecialchars($staff['time_out'] ?? ''); ?>">
		</p>
		<?php } ?>
		<p>
			<input type="submit" name="editStaffBtn" value="Save Changes">
		</p>
	</form>
	<?php } else { ?>
	<p>Staff member not found.</p>
	<?php } ?>
</body>
</html>