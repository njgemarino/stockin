<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

$success = $error = '';
$edit_mode = false;
$edit_employee = null;

// ====================== HANDLE ADD / UPDATE ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['add', 'update'])) {
    $firstname  = trim($_POST['firstname'] ?? '');
    $lastname   = trim($_POST['lastname'] ?? '');
    $birthdate  = trim($_POST['birthdate'] ?? '');
    $hiredate   = trim($_POST['hiredate'] ?? null);
    $position   = trim($_POST['position'] ?? '');
    $contact    = trim($_POST['contact'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $status     = $_POST['status'] ?? 'Active';

    if ($firstname === '' || $lastname === '') {
        $error = 'First name and Last name are required.';
    } elseif ($birthdate === '') {
        $error = 'Birthdate is required.';
    } else {
        if ($_POST['action'] === 'add') {
            $stmt = $conn->prepare("INSERT INTO employee 
                (FirstName, LastName, Birthdate, HireDate, Position, Contact, Email, Status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssssssss', $firstname, $lastname, $birthdate, $hiredate, $position, $contact, $email, $status);
            $success = 'Employee added successfully.';
        } else {
            $id = (int)($_POST['employee_id'] ?? 0);
            $stmt = $conn->prepare("UPDATE employee SET 
                FirstName=?, LastName=?, Birthdate=?, HireDate=?, Position=?, Contact=?, Email=?, Status=? 
                WHERE EmployeeID = ?");
            $stmt->bind_param('ssssssssi', $firstname, $lastname, $birthdate, $hiredate, $position, $contact, $email, $status, $id);
            $success = 'Employee updated successfully.';
        }

        if ($stmt->execute()) {
            // success message set above
        } else {
            $error = 'Operation failed. Please try again.';
        }
        $stmt->close();
    }
}

// ====================== HANDLE DELETE ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['employee_id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM employee WHERE EmployeeID = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $success = 'Employee deleted successfully.';
        $stmt->close();
    }
}

// ====================== LOAD FOR EDIT ======================
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM employee WHERE EmployeeID = ?");
    $stmt->bind_param('i', $_GET['edit']);
    $stmt->execute();
    $edit_employee = $stmt->get_result()->fetch_assoc();
    $edit_mode = $edit_employee !== null;
    $stmt->close();
}

// ====================== FETCH EMPLOYEES ======================
$query = "
    SELECT e.*, COUNT(si.StockInID) AS total_transactions 
    FROM employee e
    LEFT JOIN stock_in si ON e.EmployeeID = si.EmployeeID
    GROUP BY e.EmployeeID
    ORDER BY e.LastName, e.FirstName
";
$employees = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

require_once 'includes/header.php';
?>

<link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;600;700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --bg: #fff8fa; --card: #ffffff; --text: #3b2730; --sub: #8b6f78;
    --border: #efd6df; --accent: #b76e85; --accent-dark: #96546a;
    --danger: #b85c6c; --radius: 20px;
}

body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); }

.page-header {
    display: flex; align-items: flex-end; justify-content: space-between;
    margin-bottom: 28px; flex-wrap: wrap; gap: 12px;
}
.page-header h1 {
    font-family: 'Lora', serif; font-size: 32px; font-weight: 700;
}

.card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: 0 12px 30px rgba(183,110,133,0.12);
    overflow: hidden;
    margin-bottom: 24px;
}

.card-head {
    padding: 20px 24px;
    border-bottom: 1px solid var(--border);
    background: linear-gradient(135deg, #ffffff, #fff1f5);
}

.form-body { padding: 24px; }

.form-input {
    width: 100%; padding: 12px 14px; border: 1.5px solid var(--border);
    border-radius: 12px; font-size: 14px; background: #fffbfc;
}
.form-input:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(183,110,133,0.12);
}

.btn { padding: 13px; font-weight: 700; border-radius: 12px; cursor: pointer; }
.btn-primary { background: var(--accent); color: white; width: 100%; }
.btn-primary:hover { background: var(--accent-dark); }
.btn-danger { background: var(--danger); color: white; }

.status-active { color: #2e7d32; font-weight: 600; }
.status-inactive { color: #d32f2f; font-weight: 600; }
</style>

<div class="page-header">
    <div>
        <h1>Employees</h1>
        <p>Manage staff records and track stock transaction responsibility</p>
    </div>
    <div style="background:#f7e6ec; color:#96546a; padding:8px 18px; border-radius:999px; font-weight:700;">
        <?= count($employees) ?> Employees
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- ==================== EMPLOYEES TABLE ==================== -->
<div class="card">
    <div class="card-head">
        <strong>Employee Directory</strong>
    </div>

    <div style="overflow-x:auto;">
        <?php if (empty($employees)): ?>
            <div style="padding:80px 20px; text-align:center; color:var(--sub);">
                No employees registered yet.
            </div>
        <?php else: ?>
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#fff6f8;">
                        <th style="padding:14px 20px; text-align:left;">Employee</th>
                        <th style="padding:14px 20px;">Hired</th>
                        <th style="padding:14px 20px;">Position</th>
                        <th style="padding:14px 20px;">Contact</th>
                        <th style="padding:14px 20px;">Status</th>
                        <th style="text-align:center;">Transactions</th>
                        <th style="text-align:center; width:120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $emp): ?>
                    <tr style="border-top:1px solid var(--border);">
                        <td style="padding:16px 20px;">
                            <strong><?= htmlspecialchars($emp['FirstName'] . ' ' . $emp['LastName']) ?></strong>
                        </td>
                        <td style="padding:16px 20px; color:var(--sub);">
                            <?= $emp['HireDate'] ? date('M d, Y', strtotime($emp['HireDate'])) : '—' ?>
                        </td>
                        <td style="padding:16px 20px;"><?= htmlspecialchars($emp['Position'] ?: '—') ?></td>
                        <td style="padding:16px 20px;"><?= htmlspecialchars($emp['Contact'] ?: '—') ?></td>
                        <td style="padding:16px 20px;">
                            <span class="status-<?= strtolower($emp['Status']) ?>">
                                <?= htmlspecialchars($emp['Status']) ?>
                            </span>
                        </td>
                        <td style="text-align:center; font-weight:600;">
                            <?= number_format($emp['total_transactions']) ?>
                        </td>
                        <td style="text-align:center; padding:12px;">
                            <a href="?edit=<?= (int)$emp['EmployeeID'] ?>" 
                               style="color:var(--accent); font-weight:600; text-decoration:none;">
                                Edit
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- ==================== ADD / EDIT FORM ==================== -->
<div class="card">
    <div class="card-head">
        <strong><?= $edit_mode ? 'Edit Employee' : 'Add New Employee' ?></strong>
        <?php if ($edit_mode): ?>
            <a href="employees.php" style="color:var(--accent); text-decoration:none; font-size:14px;">Cancel Edit</a>
        <?php endif; ?>
    </div>

    <form method="POST" class="form-body">
        <input type="hidden" name="action" value="<?= $edit_mode ? 'update' : 'add' ?>">
        <?php if ($edit_mode): ?>
            <input type="hidden" name="employee_id" value="<?= (int)$edit_employee['EmployeeID'] ?>">
        <?php endif; ?>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
            <div>
                <label style="font-weight:700; font-size:13px; display:block; margin-bottom:6px;">First Name <span style="color:#b85c6c;">*</span></label>
                <input type="text" name="firstname" class="form-input" required
                       value="<?= htmlspecialchars($edit_employee['FirstName'] ?? '') ?>">
            </div>
            <div>
                <label style="font-weight:700; font-size:13px; display:block; margin-bottom:6px;">Last Name <span style="color:#b85c6c;">*</span></label>
                <input type="text" name="lastname" class="form-input" required
                       value="<?= htmlspecialchars($edit_employee['LastName'] ?? '') ?>">
            </div>
        </div>

        <div style="margin-top:16px;">
            <label style="font-weight:700; font-size:13px; display:block; margin-bottom:6px;">Birthdate <span style="color:#b85c6c;">*</span></label>
            <input type="date" name="birthdate" class="form-input" required
                   max="<?= date('Y-m-d') ?>"
                   value="<?= htmlspecialchars($edit_employee['Birthdate'] ?? '') ?>">
        </div>

        <div style="margin-top:16px;">
            <label style="font-weight:700; font-size:13px; display:block; margin-bottom:6px;">Hire Date</label>
            <input type="date" name="hiredate" class="form-input"
                   value="<?= htmlspecialchars($edit_employee['HireDate'] ?? '') ?>">
        </div>

        <div style="margin-top:16px;">
            <label style="font-weight:700; font-size:13px; display:block; margin-bottom:6px;">Position / Role</label>
            <input type="text" name="position" class="form-input" placeholder="Pump Attendant, Cashier, Manager..."
                   value="<?= htmlspecialchars($edit_employee['Position'] ?? '') ?>">
        </div>

        <div style="margin-top:16px;">
            <label style="font-weight:700; font-size:13px; display:block; margin-bottom:6px;">Contact Number</label>
            <input type="text" name="contact" class="form-input" placeholder="09123456789"
                   value="<?= htmlspecialchars($edit_employee['Contact'] ?? '') ?>">
        </div>

        <div style="margin-top:16px;">
            <label style="font-weight:700; font-size:13px; display:block; margin-bottom:6px;">Email Address</label>
            <input type="email" name="email" class="form-input" placeholder="employee@station.com"
                   value="<?= htmlspecialchars($edit_employee['Email'] ?? '') ?>">
        </div>

        <div style="margin-top:16px;">
            <label style="font-weight:700; font-size:13px; display:block; margin-bottom:6px;">Status</label>
            <select name="status" class="form-input">
                <option value="Active" <?= ($edit_employee['Status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= ($edit_employee['Status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top:28px;">
            <?= $edit_mode ? 'Update Employee' : 'Add Employee' ?>
        </button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>