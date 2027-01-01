<?php
require_once __DIR__ . "/quizdb.php";

$user_id = 1; // Temporary user ID for testing

// GET TOTAL TARGETS
$sql = "SELECT COUNT(*) AS total
        FROM study_targets
        WHERE user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_targets = $stmt->get_result()->fetch_assoc()['total'];


// GET COMPLETED TARGETS
$sql = "SELECT COUNT(*) AS completed
        FROM study_targets
        WHERE user_id = ? AND status = 'completed'";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$completed = $stmt->get_result()->fetch_assoc()['completed'];


// GET PENDING TARGETS
$sql = "SELECT COUNT(*) AS pending
        FROM study_targets
        WHERE user_id = ? AND status = 'pending'";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pending = $stmt->get_result()->fetch_assoc()['pending'];


// GET IN PROGRESS TARGETS
$sql = "SELECT COUNT(*) AS in_progress
        FROM study_targets
        WHERE user_id = ? AND status = 'in_progress'";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$in_progress = $stmt->get_result()->fetch_assoc()['in_progress'];


// CALCULATE OVERALL PROGRESS
$progress = 0;

if ($total_targets > 0) {
    $progress = round(($completed / $total_targets) * 100);
}


// GET TARGET LIST
$sql = "SELECT *
        FROM study_targets
        WHERE user_id = ?
        ORDER BY target_date ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>QuizLah - My Progress</title>

<link rel="stylesheet" href="../assets/css/design.css">

<style>
body {
    background: #E8F8DC;
    color: #123B75;
    font-family: Arial, sans-serif;
    padding: 30px;
}

h1 {
    color: #0D47A1;
    font-size: 32px;
    margin-bottom: 8px;
}

.subtitle {
    color: #64748B;
    margin-bottom: 25px;
}

.summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 15px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.05);
    border-left: 5px solid #1565C0;
}

.card:nth-child(2) {
    border-left-color: #4CAF50;
}

.card:nth-child(3) {
    border-left-color: #1565C0;
}

.card:nth-child(4) {
    border-left-color: #4CAF50;
}

.card h3 {
    font-size: 14px;
    color: #64748B;
    margin: 0 0 12px;
}

.card p {
    font-size: 30px;
    font-weight: bold;
    color: #0D47A1;
    margin: 0;
}

.progress-bar {
    width: 100%;
    height: 9px;
    background: #E5E7EB;
    border-radius: 20px;
    margin-top: 15px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: #4CAF50;
    border-radius: 20px;
}

.section {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    margin-bottom: 25px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.05);
}

.section-header {
    background: #0D47A1;
    color: white;
    padding: 18px 22px;
    font-size: 20px;
    font-weight: bold;
}

.section-content {
    padding: 22px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #B3E5FC;
    color: #0D47A1;
    text-align: left;
    padding: 14px;
}

td {
    padding: 14px;
    border-bottom: 1px solid #D5E3EE;
}

tr:hover {
    background: #F5FAFF;
}

.status {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: bold;
}

.pending {
    background: #FFF3CD;
    color: #856404;
}

.in_progress {
    background: #D1ECF1;
    color: #0C5460;
}

.completed {
    background: #D4EDDA;
    color: #155724;
}

.back-link {
    display: inline-block;
    margin-top: 5px;
    color: #0D47A1;
    font-weight: bold;
    text-decoration: none;
}

.back-link:hover {
    text-decoration: underline;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #64748B;
}

@media (max-width: 900px) {
    .summary {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    body {
        padding: 15px;
    }

    .summary {
        grid-template-columns: 1fr;
    }

    .section-content {
        overflow-x: auto;
    }

    table {
        min-width: 700px;
    }
}
</style>
</head>

<body>

<h1>My Learning Progress 📊</h1>

<p class="subtitle">
Track your learning goals and monitor your achievement.
</p>

<!-- PROGRESS OVERVIEW -->

<div class="summary">

    <div class="card">
        <h3>Total Targets</h3>
        <p><?php echo $total_targets; ?></p>
    </div>

    <div class="card">
        <h3>Completed Targets</h3>
        <p><?php echo $completed; ?></p>
    </div>

    <div class="card">
        <h3>In Progress Targets</h3>
        <p><?php echo $in_progress; ?></p>
    </div>

    <div class="card">
        <h3>Overall Progress</h3>
        <p><?php echo $progress; ?>%</p>

        <div class="progress-bar">
            <div class="progress-fill"
                 style="width: <?php echo $progress; ?>%;">
            </div>
        </div>
    </div>

</div>

<!-- LEARNING TARGET LIST -->

<div class="section">

    <div class="section-header">
        📚 My Learning Targets
    </div>

    <div class="section-content">

        <table>

            <tr>
                <th>ID</th>
                <th>Subject</th>
                <th>Target Score</th>
                <th>Current Score</th>
                <th>Target Date</th>
                <th>Status</th>
            </tr>

            <?php if ($result->num_rows > 0) { ?>

                <?php while ($row = $result->fetch_assoc()) { ?>

                    <tr>
                        <td><?php echo $row['id']; ?></td>

                        <td>
                            <?php echo htmlspecialchars($row['subject']); ?>
                        </td>

                        <td>
                            <?php echo $row['target_score']; ?>%
                        </td>

                        <td>
                            <?php echo $row['current_score']; ?>%
                        </td>

                        <td>
                            <?php echo date("d M Y", strtotime($row['target_date'])); ?>
                        </td>

                        <td>
                            <?php
                            $status_class = $row['status'];
                            $status_label = ucfirst(str_replace('_', ' ', $row['status']));
                            ?>

                            <span class="status <?php echo htmlspecialchars($status_class); ?>">
                                <?php echo htmlspecialchars($status_label); ?>
                            </span>
                        </td>
                    </tr>

                <?php } ?>

            <?php } else { ?>

                <tr>
                    <td colspan="6" class="empty">
                        No learning targets found. Add your first target!
                    </td>
                </tr>

            <?php } ?>

        </table>

    </div>

</div>

<a class="back-link" href="../targets.php">
← Back to Learning Targets
</a>

</body>
</html>
