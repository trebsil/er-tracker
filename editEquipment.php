<?php require_once 'core/auth.php'; requireRole('hospital_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php
$equipment = isset($_GET['equipment_id']) ? getEquipmentByID($pdo, $_GET['equipment_id']) : false;
if ($equipment && $equipment['hospital_id'] != $_SESSION['hospital_id']) { $equipment = false; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Edit Equipment</title>
</head>
<body>
	<p><a href="manageEquipment.php">&larr; Back to equipment</a></p>
	<?php if ($equipment) { ?>
	<h1>Edit <?php echo htmlspecialchars($equipment['equipment_name']); ?></h1>
	<p>Note: equipment <strong>status</strong> (Available, In Use, etc.) is updated by nurses and doctors. This page changes the equipment's details.</p>
	<form action="core/handleForms.php" method="POST">
		<input type="hidden" name="equipment_id" value="<?php echo $equipment['id']; ?>">
		<p>
			<label for="equipment_name">Name</label>
			<input type="text" name="equipment_name" id="equipment_name" value="<?php echo htmlspecialchars($equipment['equipment_name']); ?>">
		</p>
		<p>
			<label for="equipment_type">Type</label>
			<input type="text" name="equipment_type" id="equipment_type" value="<?php echo htmlspecialchars($equipment['equipment_type']); ?>">
		</p>
		<p>
			<label for="location">Location</label>
			<input type="text" name="location" id="location" value="<?php echo htmlspecialchars($equipment['location'] ?? ''); ?>">
		</p>
		<p>
			<input type="submit" name="editEquipmentBtn" value="Save Changes">
		</p>
	</form>
	<?php } else { ?>
	<p>Equipment not found.</p>
	<?php } ?>
</body>
</html>