<?php require_once 'core/auth.php'; requireRole(['doctor', 'nurse']); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php $availableBeds = getAvailableBedsForAssignment($pdo, $_SESSION['hospital_id']); ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Patients</title>
</head>
<body>
	<p>Logged in as <strong><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></strong>
		(<?php echo htmlspecialchars($_SESSION['role']); ?>) |
		<a href="<?php echo $_SESSION['role'] === 'doctor' ? 'dashboardDoctor.php' : 'dashboardNurse.php'; ?>">&larr; Back to dashboard</a> |
		<a href="logout.php">Logout</a></p>
	<h1>Patients</h1>
	<?php flashMessage(); ?>

	<h3>Register New Patient</h3>
	<form action="core/handleForms.php" method="POST">
		<p>
			<label for="first_name">First Name</label>
			<input type="text" name="first_name" id="first_name">
			<label for="last_name">Last Name</label>
			<input type="text" name="last_name" id="last_name">
		</p>
		<p>
			<label for="age">Age</label>
			<input type="number" name="age" id="age" min="0">
			<label for="sex">Sex</label>
			<input type="text" name="sex" id="sex">
			<label for="phone_number">Phone</label>
			<input type="text" name="phone_number" id="phone_number">
		</p>
		<p>
			<label for="arrival_mode">Arrival Mode</label>
			<select name="arrival_mode" id="arrival_mode">
				<option value="walk_in">Walk-in</option>
				<option value="ambulance">Ambulance</option>
			</select>
		</p>
		<p>
			<label for="main_complaint">Main Complaint</label>
			<input type="text" name="main_complaint" id="main_complaint" style="width: 300px;">
		</p>
		<p>
			<input type="submit" name="registerPatientBtn" value="Register Patient">
		</p>
	</form>

	<table border="1" cellpadding="8" cellspacing="0" style="margin-top: 20px;">
		<tr>
			<th>Name</th>
			<th>Complaint</th>
			<th>Arrival</th>
			<th>Priority</th>
			<th>Status</th>
			<th>Bed</th>
			<th>Actions</th>
		</tr>
		<?php foreach (getPatientsByHospital($pdo, $_SESSION['hospital_id']) as $p) { ?>
		<tr>
			<td><?php echo htmlspecialchars($p['first_name'] . ' ' . $p['last_name']); ?></td>
			<td><?php echo htmlspecialchars($p['main_complaint']); ?></td>
			<td><?php echo htmlspecialchars($p['arrival_mode']); ?></td>
			<td>
				<form action="core/handleForms.php" method="POST" style="display:inline;">
					<input type="hidden" name="patient_id" value="<?php echo $p['id']; ?>">
					<select name="priority_level">
						<option value="">-</option>
						<?php for ($i = 1; $i <= 5; $i++) { ?>
						<option value="<?php echo $i; ?>" <?php echo (string)$p['priority_level'] === (string)$i ? 'selected' : ''; ?>><?php echo $i; ?></option>
						<?php } ?>
					</select>
					<input type="submit" name="setPriorityBtn" value="Set">
				</form>
			</td>
			<td><?php echo htmlspecialchars($p['status']); ?></td>
			<td>
				<?php if ($p['current_bed_id']) { ?>
					#<?php echo $p['current_bed_id']; ?> (<?php echo htmlspecialchars($p['current_bed_type']); ?>)
				<?php } else { ?>
					none
				<?php } ?>
			</td>
			<td>
				<?php if ($p['status'] === 'waiting' && !$p['current_bed_id']) { ?>
				<form action="core/handleForms.php" method="POST" style="display:inline;">
					<input type="hidden" name="patient_id" value="<?php echo $p['id']; ?>">
					<select name="bed_id">
						<?php foreach ($availableBeds as $b) { ?>
						<option value="<?php echo $b['id']; ?>">#<?php echo $b['id']; ?> - <?php echo htmlspecialchars($b['bed_type']); ?> (<?php echo htmlspecialchars($b['status']); ?>)</option>
						<?php } ?>
					</select>
					<input type="submit" name="assignBedBtn" value="Assign Bed">
				</form>
				<?php } ?>
				<?php if ($p['current_bed_id'] && $_SESSION['role'] === 'doctor') { ?>
				<form action="core/handleForms.php" method="POST" style="display:inline;">
					<input type="hidden" name="patient_id" value="<?php echo $p['id']; ?>">
					<select name="new_status">
						<option value="discharged">Discharge</option>
						<option value="transferred">Transfer</option>
					</select>
					<input type="submit" name="dischargeTransferBtn" value="Confirm">
				</form>
				<?php } ?>
			</td>
		</tr>
		<?php } ?>
	</table>
</body>
</html>