<?php require_once 'core/auth.php'; requireLogin(); ?>
<?php require_once 'core/dbConfig.php'; ?>
<?php require_once 'core/models.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<title>Notifications</title>
</head>
<body>
	<p><a href="<?php echo dashboardForRole($_SESSION['role']); ?>">&larr; Back to dashboard</a></p>
	<h1>Notifications</h1>
	<table border="1" cellpadding="8" cellspacing="0" style="margin-top: 20px;">
		<tr>
			<th>Message</th>
			<th>Sent At</th>
			<th>Read?</th>
			<th>Actions</th>
		</tr>
		<?php foreach (getNotificationsForUser($pdo, $_SESSION['user_id']) as $n) { ?>
		<tr>
			<td><?php echo htmlspecialchars($n['message']); ?></td>
			<td><?php echo $n['sent_at']; ?></td>
			<td><?php echo $n['is_read'] ? 'Yes' : 'No'; ?></td>
			<td>
				<?php if (!$n['is_read']) { ?>
				<form action="core/handleForms.php" method="POST">
					<input type="hidden" name="notification_id" value="<?php echo $n['id']; ?>">
					<input type="submit" name="markNotificationReadBtn" value="Mark as Read">
				</form>
				<?php } ?>
			</td>
		</tr>
		<?php } ?>
	</table>
</body>
</html>