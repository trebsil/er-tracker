<?php require_once 'core/auth.php'; requireRole('hospital_admin'); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<?php
$bed = isset($_GET['bed_id']) ? getBedByID($pdo, $_GET['bed_id']) : false;
if ($bed && $bed['hospital_id'] != $_SESSION['hospital_id']) { $bed = false; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Edit Bed</title>
</head>
<body>
	<p><a href="manageBeds.php">&larr; Back to beds</a></p>
	<?php if ($bed) { ?>
	<h1>Edit Bed #<?php echo $bed['id']; ?></h1>
	<p>Note: a bed's <strong>status</strong> (Available, Occupied, etc.) is updated by nurses and doctors as patients move through. This page only changes the bed's type.</p>
	<form action="core/handleForms.php" method="POST">
		<input type="hidden" name="bed_id" value="<?php echo $bed['id']; ?>">
		<label for="bed_type">Type</label>
		<select name="bed_type" id="bed_type">
			<?php foreach (['er', 'icu', 'general', 'pediatric'] as $type) { ?>
			<option value="<?php echo $type; ?>" <?php echo $bed['bed_type'] === $type ? 'selected' : ''; ?>><?php echo ucfirst($type); ?></option>
			<?php } ?>
		</select>
		<input type="submit" name="editBedBtn" value="Save Changes">
	</form>
	<?php } else { ?>
	<p>Bed not found.</p>
	<?php } ?>
</body>
</html>