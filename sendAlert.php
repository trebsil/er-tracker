<?php require_once 'core/auth.php'; requireRole('ambulance_crew'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php $hospital = isset($_GET['hospital_id']) ? getHospitalByID($pdo, $_GET['hospital_id']) : false; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Send Pre-Arrival Alert</title>
</head>
<body>
	<p><a href="searchHospitals.php">&larr; Back to hospital search</a></p>
	<?php if ($hospital) { ?>
	<h1>Send Alert to <?php echo htmlspecialchars($hospital['hospital_name']); ?></h1>
	<form action="core/handleForms.php" method="POST">
		<input type="hidden" name="hospital_id" value="<?php echo $hospital['id']; ?>">
		<p>
			<label for="patient_condition">Patient Condition</label>
			<input type="text" name="patient_condition" id="patient_condition" style="width: 300px;">
		</p>
		<p>
			<label for="priority_level">Priority (1 = most critical, 5 = least)</label>
			<select name="priority_level" id="priority_level">
				<?php for ($i = 1; $i <= 5; $i++) { ?>
				<option value="<?php echo $i; ?>"><?php echo $i; ?></option>
				<?php } ?>
			</select>
		</p>
		<p>
			<label for="eta">Estimated Time of Arrival</label>
			<input type="datetime-local" name="eta" id="eta">
		</p>
		<p>
			<label for="equipment_needed">Equipment Needed</label>
			<input type="text" name="equipment_needed" id="equipment_needed">
		</p>
		<p>
			<input type="submit" name="sendAlertBtn" value="Send Alert">
		</p>
	</form>
	<?php } else { ?>
	<p>Hospital not found.</p>
	<?php } ?>
</body>
</html>