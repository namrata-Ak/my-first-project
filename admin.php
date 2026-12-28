<?php
session_start();
ob_start();

$conn = new mysqli("localhost", "root", "", "dhl_media_db");

if ($conn->connect_error) {
    die("Database Connection Failed");
}

$conn->set_charset("utf8mb4");

$adminPassword = "DHL@Admin2026";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function clean($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// LOGIN
if (isset($_POST['login'])) {

    if (hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')
        && ($_POST['password'] ?? '') === $adminPassword) {

        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;

        header("Location: admin.php");
        exit;

    } else {
        $error = "Incorrect Password!";
    }
}

// LOGOUT
if (isset($_POST['logout'])) {

    if (hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {

        $_SESSION = [];
        session_destroy();

        header("Location: admin.php");
        exit;
    }
}

if (!empty($_SESSION['admin_logged_in'])) {

    // DELETE ENQUIRY
    if (isset($_POST['delete_enquiry'])) {

        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            die("Invalid request");
        }

        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0) {

            $stmt = $conn->prepare(
                "DELETE FROM contacts WHERE id = ?"
            );

            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        }

        header("Location: admin.php");
        exit;
    }

    // DOWNLOAD CSV - SIX COLUMNS
    if (isset($_GET['download'])) {

        ini_set('display_errors', '0');
        ini_set('html_errors', '0');
        error_reporting(0);

        $result = $conn->query("
            SELECT
                id,
                full_name,
                email,
                mobile,
                subject,
                message
            FROM contacts
            ORDER BY id DESC
        ");

        if (!$result) {
            http_response_code(500);
            exit("Unable to export enquiries.");
        }

        while (ob_get_level()) {
            ob_end_clean();
        }

        header("Content-Type: text/csv; charset=UTF-8");
        header("Content-Disposition: attachment; filename=DHL_MEDIA_Enquiries.csv");
        header("Cache-Control: no-store, no-cache, must-revalidate");
        header("Pragma: no-cache");
        header("Expires: 0");

        $output = fopen("php://output", "w");

        // Excel UTF-8 support
        fwrite($output, "\xEF\xBB\xBF");

        // CSV HEADINGS
        fputcsv($output, [
            'ID',
            'Full Name',
            'Email',
            'Mobile',
            'Subject',
            'Message'
        ], ',', '"', '');

        // CSV DATA
        while ($row = $result->fetch_assoc()) {

            $safeValue = function ($value) {
                $value = (string)($value ?? '');

                if (preg_match('/^[\s]*[=+\-@\t\r]/', $value)) {
                    $value = "'" . $value;
                }

                return $value;
            };

            $mobile = str_replace(
                '"',
                '""',
                (string)($row['mobile'] ?? '')
            );

            fputcsv($output, [
                $safeValue($row['id']),
                $safeValue($row['full_name']),
                $safeValue($row['email']),
                '="' . $mobile . '"',
                $safeValue($row['subject']),
                $safeValue($row['message'])
            ], ',', '"', '');
        }

        fclose($output);
        $result->free();

        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>DHL MEDIA | Admin Dashboard</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: #080808;
    color: white;
    font-family: Arial, sans-serif;
    padding: 35px 5%;
}

.header {
    text-align: center;
    margin-bottom: 35px;
}

.header h1 {
    color: #D4AF37;
    font-size: 34px;
}

.header p {
    color: #aaa;
    margin-top: 10px;
}

h2 {
    color: #D4AF37;
    margin-bottom: 20px;
}

/* LOGIN */

.login-box {
    max-width: 450px;
    margin: 80px auto;
    padding: 35px;
    background: #171717;
    border: 1px solid #D4AF37;
    border-radius: 12px;
}

input, select {
    padding: 13px;
    background: #080808;
    color: white;
    border: 1px solid #555;
    border-radius: 5px;
}

.login-box input {
    width: 100%;
    margin: 20px 0;
}

button, .btn {
    background: #D4AF37;
    color: #080808;
    border: none;
    padding: 12px 20px;
    border-radius: 5px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

button:hover, .btn:hover {
    background: #f0cf55;
}

/* DASHBOARD HEADER */

.top-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin: 25px 0;
}

.logout {
    background: #333;
    color: white;
}

/* DASHBOARD COUNTERS */

.dashboard-cards {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin: 25px 0 35px;
}

.dashboard-card {
    background: #171717;
    border: 1px solid #444;
    border-radius: 12px;
    padding: 25px 18px;
    text-align: center;
    transition: 0.3s;
}

.dashboard-card:hover {
    border-color: #D4AF37;
    transform: translateY(-4px);
}

.dashboard-card h3 {
    color: #aaa;
    font-size: 15px;
    margin-bottom: 15px;
}

.dashboard-card h1 {
    color: #D4AF37;
    font-size: 35px;
}

/* SEARCH CUSTOMER */

.search-section {
    background: #171717;
    padding: 22px;
    border: 1px solid #444;
    border-radius: 12px;
    margin-bottom: 30px;
}

.search-section h2 {
    margin-bottom: 15px;
}

.search-form {
    display: flex;
    gap: 10px;
}

.search-form input {
    flex: 1;
    min-width: 0;
}

.clear-btn {
    background: #444;
    color: white;
}

/* ENQUIRY TABLE */

.table-container {
    width: 100%;
    overflow-x: auto;
    background: #171717;
    border: 1px solid #D4AF37;
    border-radius: 10px;
    margin-top: 20px;
}

.enquiry-table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
    text-align: left;
}

.enquiry-table th {
    background: #D4AF37;
    color: #080808;
    padding: 16px 12px;
    font-size: 14px;
    white-space: nowrap;
    border: 1px solid #444;
}

.enquiry-table td {
    padding: 14px 12px;
    border: 1px solid #444;
    color: #eee;
    font-size: 13px;
    line-height: 1.5;
    vertical-align: middle;
}

.enquiry-table tbody tr:nth-child(even) {
    background: #202020;
}

.enquiry-table tbody tr:hover {
    background: #292519;
}

.enquiry-table td.message-cell {
    min-width: 200px;
    max-width: 280px;
    overflow-wrap: anywhere;
}

.enquiry-table td.date-cell {
    min-width: 150px;
    white-space: nowrap;
}

.delete-btn {
    background: #b52b2b;
    color: white;
    padding: 9px 12px;
    font-size: 12px;
}

.delete-btn:hover {
    background: #e03b3b;
}

.empty {
    text-align: center;
    padding: 35px;
    color: #aaa;
    background: #171717;
    border-radius: 10px;
    border: 1px solid #444;
}

.error {
    color: #ff7777;
    margin: 12px 0;
}

/* RESPONSIVE */

@media(max-width:600px) {

    body {
        padding: 20px 4%;
    }

    .dashboard-cards {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .dashboard-card {
        padding: 18px 8px;
    }

    .dashboard-card h1 {
        font-size: 26px;
    }

    .search-form {
        flex-wrap: wrap;
    }

    .search-form input {
        width: 100%;
        flex-basis: 100%;
    }

    .top-actions {
        align-items: flex-start;
    }
}

</style>

</head>

<body>

<div class="header">

    <h1>DHL MEDIA</h1>

    <p>Digital Creative Agency - Admin Dashboard</p>

</div>

<?php if (empty($_SESSION['admin_logged_in'])): ?>

<!-- ADMIN LOGIN -->

<div class="login-box">

    <h2>Admin Login</h2>

    <p>Login to manage customer enquiries.</p>

    <?php if (!empty($error)): ?>
        <p class="error"><?php echo clean($error); ?></p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
        value="<?php echo clean($_SESSION['csrf_token']); ?>">

        <input type="password"
        name="password"
        placeholder="Enter Admin Password"
        required>

        <button type="submit" name="login">LOGIN</button>

    </form>

</div>

<?php else: ?>

<?php

// DASHBOARD COUNTERS

$countResult = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(
            CASE
                WHEN status = 'New'
                OR status IS NULL
                OR status = ''
                THEN 1 ELSE 0
            END
        ), 0) AS new_count
    FROM contacts
");

$counts = $countResult->fetch_assoc();

$total = (int)$counts['total'];
$newCount = (int)$counts['new_count'];

// CUSTOMER SEARCH

$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $searchTerm = "%" . $search . "%";

    $stmt = $conn->prepare("
        SELECT *
        FROM contacts
        WHERE full_name LIKE ?
        OR email LIKE ?
        OR mobile LIKE ?
        ORDER BY id DESC
    ");

    $stmt->bind_param(
        "sss",
        $searchTerm,
        $searchTerm,
        $searchTerm
    );

    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query(
        "SELECT * FROM contacts ORDER BY id DESC"
    );
}

?>

<!-- DASHBOARD COUNTERS -->

<div class="dashboard-cards">

    <div class="dashboard-card">

        <h3>Total Enquiries</h3>

        <h1><?php echo $total; ?></h1>

    </div>

    <div class="dashboard-card">

        <h3>New Enquiries</h3>

        <h1><?php echo $newCount; ?></h1>

    </div>

</div>

<!-- TOP ACTIONS -->

<div class="top-actions">

    <h2>Customer Enquiries</h2>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">

        <a href="admin.php?download=1" class="btn">
            DOWNLOAD CSV
        </a>

        <form method="POST">

            <input type="hidden" name="csrf_token"
            value="<?php echo clean($_SESSION['csrf_token']); ?>">

            <button type="submit" name="logout" class="logout">
                LOGOUT
            </button>

        </form>

    </div>

</div>

<!-- SEARCH CUSTOMER -->

<div class="search-section">

    <h2>Search Customer</h2>

    <form method="GET" class="search-form">

        <input type="text"
        name="search"
        placeholder="Enter customer name, email or mobile number"
        value="<?php echo clean($search); ?>">

        <button type="submit">SEARCH</button>

        <a href="admin.php" class="btn clear-btn">CLEAR</a>

    </form>

</div>

<!-- CUSTOMER ENQUIRIES TABLE -->

<?php if ($result && $result->num_rows > 0): ?>

<div class="table-container">

    <table class="enquiry-table">

        <thead>

            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Mobile</th>
                <th>Subject</th>
                <th>Message</th>
                <th>Submitted Date</th>
                <th>Action</th>
            </tr>

        </thead>

        <tbody>

        <?php while ($row = $result->fetch_assoc()): ?>

            <tr>

                <td>
                    <?php echo (int)$row['id']; ?>
                </td>

                <td>
                    <?php echo clean($row['full_name']); ?>
                </td>

                <td>
                    <?php echo clean($row['email']); ?>
                </td>

                <td>
                    <?php echo clean($row['mobile']); ?>
                </td>

                <td>
                    <?php echo clean($row['subject']); ?>
                </td>

                <td class="message-cell">
                    <?php echo nl2br(clean($row['message'])); ?>
                </td>

                <td class="date-cell">
                    <?php echo clean($row['created_at']); ?>
                </td>

                <td>

                    <form method="POST"
                    onsubmit="return confirm('Are you sure you want to delete this enquiry permanently?');">

                        <input type="hidden" name="csrf_token"
                        value="<?php echo clean($_SESSION['csrf_token']); ?>">

                        <input type="hidden" name="id"
                        value="<?php echo (int)$row['id']; ?>">

                        <button type="submit"
                        name="delete_enquiry"
                        class="delete-btn">

                            DELETE

                        </button>

                    </form>

                </td>

            </tr>

        <?php endwhile; ?>

        </tbody>

    </table>

</div>

<?php else: ?>

<div class="empty">

    <h2>No Customer Enquiries Found</h2>

    <p>No matching customer enquiries found.</p>

</div>

<?php endif; ?>

<?php endif; ?>

</body>
</html>

<?php
$conn->close();
?>