<?php
require_once __DIR__ . "/quizdb.php";

$user_id = 1; // Temporary user ID for testing
$message = "";

// ADD LEARNING TARGET
if (isset($_POST['add_target'])) {

    $subject = trim($_POST['subject']);
    $target_score = filter_input(INPUT_POST, 'target_score', FILTER_VALIDATE_INT);
    $current_score = filter_input(INPUT_POST, 'current_score', FILTER_VALIDATE_INT);
    $target_date = $_POST['target_date'] ?? "";

    if (
        $subject == "" ||
        strlen($subject) > 100 ||
        $target_score === false ||
        $target_score === null ||
        $target_score < 0 ||
        $target_score > 100 ||
        $current_score === false ||
        $current_score === null ||
        $current_score < 0 ||
        $current_score > 100 ||
        $target_date == ""
    ) {
        $message = "Please enter valid learning target details.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO study_targets
            (user_id, subject, target_score, current_score, target_date)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "isiis",
            $user_id,
            $subject,
            $target_score,
            $current_score,
            $target_date
        );

        if ($stmt->execute()) {
            header("Location: targets.php");
            exit();
        } else {
            $message = "Unable to add learning target.";
        }
    }
}

// DELETE LEARNING TARGET
if (isset($_GET['delete'])) {

    $id = filter_input(INPUT_GET, 'delete', FILTER_VALIDATE_INT);

    if ($id !== false && $id !== null && $id > 0) {

        $stmt = $conn->prepare(
            "DELETE FROM study_targets
            WHERE id = ? AND user_id = ?"
        );

        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
    }

    header("Location: targets.php");
    exit();
}

// FILTER
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';

$sql = "SELECT * FROM study_targets WHERE user_id = ?";
$params = [$user_id];
$types = "i";

if ($status_filter != "") {
    $sql .= " AND status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($date_filter != "") {
    $sql .= " AND target_date = ?";
    $params[] = $date_filter;
    $types .= "s";
}

$sql .= " ORDER BY target_date ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// SUMMARY
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM study_targets WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_targets = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM study_targets
     WHERE user_id = ? AND status = 'completed'"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$completed_targets = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM study_targets
     WHERE user_id = ? AND status = 'pending'"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pending_targets = $stmt->get_result()->fetch_assoc()['total'];

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM study_targets
     WHERE user_id = ? AND status = 'in_progress'"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$in_progress_targets = $stmt->get_result()->fetch_assoc()['total'];

$progress = ($total_targets > 0)
    ? round(($completed_targets / $total_targets) * 100)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Learning Targets | QuizLah</title>

<link rel="stylesheet" href="../assets/css/design.css">

<style>
:root {
    --blue: #0D47A1;
    --dark-blue: #123B75;
    --button-blue: #1565C0;
    --light-blue: #B3E5FC;
    --green-bg: #E8F8DC;
    --white: #FFFFFF;
    --text: #496584;
    --border: #D5E3EE;
}

* {
    box-sizing: border-box;
}

body {
    background: var(--green-bg);
    color: var(--dark-blue);
    padding: 25px;
    font-family: Arial, sans-serif;
}

.page-header {
    margin-bottom: 22px;
}

.page-header h1 {
    color: var(--blue);
    font-size: 30px;
    margin: 0 0 8px;
}

.page-header p {
    color: var(--text);
    margin: 0;
    font-size: 15px;
}

.summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 22px;
}

.summary-card {
    background: white;
    padding: 20px;
    border-radius: 14px;
    box-shadow: 0 3px 10px rgba(13,71,161,0.08);
    border-left: 5px solid var(--button-blue);
}

.summary-card h3 {
    margin: 0 0 10px;
    color: var(--text);
    font-size: 14px;
}

.summary-card .number {
    font-size: 30px;
    font-weight: bold;
    color: var(--blue);
}

.progress-card {
    border-left-color: #4CAF50;
}

.progress-bar {
    background: #E5EAF0;
    height: 8px;
    border-radius: 10px;
    margin-top: 12px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: var(--button-blue);
    border-radius: 10px;
}

.panel {
    background: white;
    border-radius: 14px;
    box-shadow: 0 3px 10px rgba(13,71,161,0.08);
    margin-bottom: 22px;
    overflow: hidden;
}

.panel-header {
    background: var(--blue);
    color: white;
    padding: 15px 20px;
    font-size: 19px;
    font-weight: bold;
}

.panel-body {
    padding: 20px;
}

.target-form {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1.3fr auto;
    gap: 15px;
    align-items: end;
    margin: 0;
    padding: 0;
    background: white;
    box-shadow: none;
}

.target-form label {
    display: block;
    font-weight: bold;
    color: var(--dark-blue);
    margin-bottom: 7px;
    font-size: 14px;
}

.target-form input {
    width: 100%;
    padding: 11px;
    margin: 0;
    border: 1px solid var(--border);
    border-radius: 8px;
}

.target-form button {
    height: 42px;
    white-space: nowrap;
}

.filter-form {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
    margin: 0;
    padding: 0;
    background: white;
    box-shadow: none;
}

.filter-form label {
    font-weight: bold;
    font-size: 14px;
}

.filter-form select,
.filter-form input {
    margin: 0;
    padding: 10px;
    border: 1px solid var(--border);
    border-radius: 8px;
}

.btn {
    display: inline-block;
    padding: 10px 15px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
    font-size: 13px;
    border: none;
    cursor: pointer;
    transition: 0.2s;
}

.btn-blue {
    background: var(--button-blue);
    color: white;
}

.btn-blue:hover {
    background: var(--blue);
    color: white;
}

.btn-reset {
    background: white;
    color: var(--button-blue);
    border: 1px solid var(--button-blue);
}

.btn-edit {
    background: #E3F2FD;
    color: var(--blue);
    border: 1px solid var(--button-blue);
}

.btn-delete {
    background: #FDECEC;
    color: #C62828;
    border: 1px solid #E57373;
}

.table-wrapper {
    overflow-x: auto;
}

.target-table {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
    padding: 0;
    box-shadow: none;
    border-radius: 0;
}

.target-table th {
    background: var(--light-blue);
    color: var(--blue);
}

.target-table td,
.target-table th {
    padding: 12px 14px;
    border: 1px solid var(--border);
    text-align: left;
}

.target-table tr:nth-child(even) {
    background: #F3FAF0;
}

.target-table tr:hover {
    background: #E1F2FF;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.pending {
    background: #FFF0C2;
    color: #A65C00;
}

.in_progress {
    background: #E3F2FD;
    color: #1565C0;
}

.completed {
    background: #D1F2C2;
    color: #216E39;
}

.actions {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}

.actions .btn {
    padding: 7px 11px;
}

.empty-message {
    text-align: center;
    padding: 25px;
    color: var(--text);
}

.message {
    background: #FFF0C2;
    color: #805500;
    padding: 12px 18px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.back-link {
    display: inline-block;
    margin-top: 5px;
    color: var(--blue);
    font-weight: bold;
}

@media (max-width: 1100px) {
    .target-form {
        grid-template-columns: repeat(2, 1fr);
    }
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

    .target-form {
        grid-template-columns: 1fr;
    }

    .filter-form {
        align-items: stretch;
        flex-direction: column;
    }
}
</style>
</head>

<body>

<div class="page-header">
    <h1>Learning Targets 🎯</h1>
    <p>Set your study goals and track your achievement.</p>
</div>

<?php if ($message != ""): ?>
<div class="message">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<!-- SUMMARY -->

<div class="summary">

    <div class="summary-card">
        <h3>Total Targets</h3>
        <div class="number"><?php echo $total_targets; ?></div>
    </div>

    <div class="summary-card progress-card">
        <h3>Completed Targets</h3>
        <div class="number"><?php echo $completed_targets; ?></div>
    </div>

    <div class="summary-card">
        <h3>Pending Targets</h3>
        <div class="number"><?php echo $pending_targets; ?></div>
    </div>

    <div class="summary-card progress-card">
        <h3>Overall Progress</h3>
        <div class="number"><?php echo $progress; ?>%</div>

        <div class="progress-bar">
            <div class="progress-fill"
                 style="width: <?php echo $progress; ?>%">
            </div>
        </div>
    </div>

</div>

<!-- ADD TARGET -->

<div class="panel">

    <div class="panel-header">
        + Add New Learning Target
    </div>

    <div class="panel-body">

        <form method="POST" class="target-form">

            <div>
                <label>Subject *</label>
                <input type="text"
                       name="subject"
                       maxlength="100"
                       placeholder="e.g. Web Development"
                       required>
            </div>

            <div>
                <label>Target Score *</label>
                <input type="number"
                       name="target_score"
                       min="0"
                       max="100"
                       placeholder="85"
                       required>
            </div>

            <div>
                <label>Current Score *</label>
                <input type="number"
                       name="current_score"
                       min="0"
                       max="100"
                       placeholder="0"
                       value="0"
                       required>
            </div>

            <div>
                <label>Target Date *</label>
                <input type="date"
                       name="target_date"
                       required>
            </div>

            <div>
                <button type="submit"
                        name="add_target"
                        class="btn btn-blue">
                    + Add Target
                </button>
            </div>

        </form>

    </div>

</div>

<!-- MY TARGETS -->

<div class="panel">

    <div class="panel-header">
        🎯 My Learning Targets
    </div>

    <div class="panel-body">

        <form method="GET" class="filter-form">

            <label>Filter by Status:</label>

            <select name="status">
                <option value="">All Status</option>

                <option value="pending"
                    <?php if ($status_filter == "pending") echo "selected"; ?>>
                    Pending
                </option>

                <option value="in_progress"
                    <?php if ($status_filter == "in_progress") echo "selected"; ?>>
                    In Progress
                </option>

                <option value="completed"
                    <?php if ($status_filter == "completed") echo "selected"; ?>>
                    Completed
                </option>
            </select>

            <label>Filter by Date:</label>

            <input type="date"
                   name="date"
                   value="<?php echo htmlspecialchars($date_filter); ?>">

            <button type="submit" class="btn btn-blue">
                Filter
            </button>

            <a href="targets.php" class="btn btn-reset">
                Reset
            </a>

        </form>

    </div>

    <div class="table-wrapper">

        <table class="target-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Subject</th>
                    <th>Target Score</th>
                    <th>Current Score</th>
                    <th>Target Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($result->num_rows > 0): ?>

                <?php while ($row = $result->fetch_assoc()): ?>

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
                        <?php $status_class = $row['status']; ?>

                        <span class="status <?php echo htmlspecialchars($status_class); ?>">
                            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $row['status']))); ?>
                        </span>
                    </td>

                    <td>
                        <div class="actions">

                            <a href="edit_target.php?id=<?php echo $row['id']; ?>"
                               class="btn btn-edit">
                                Edit
                            </a>

                            <a href="targets.php?delete=<?php echo $row['id']; ?>"
                               class="btn btn-delete"
                               onclick="return confirm('Are you sure you want to delete this target?');">
                                Delete
                            </a>

                        </div>
                    </td>
                </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="empty-message">
                        No learning targets found. Add a new target to get started!
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<a href="../index.php" class="back-link">
    ← Back to Home
</a>

</body>
</html>
