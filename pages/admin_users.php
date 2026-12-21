<?php
// User management
require_once "../includes/auth.php";
require_login("admin");
require_once "../includes/db.php";

// Form errors and old values
$errors = $errors ?? [];
$old = $old ?? [];

$role_names = ["officer" => "Sales & Warranty Officer", "technician" => "Service Technician"];

// Load account for editing
if (count($old) == 0 && isset($_GET["edit"])) {
    $edit_id = filter_var($_GET["edit"], FILTER_VALIDATE_INT);
    if ($edit_id !== false) {
        $stmt = $conn->prepare("SELECT user_id, full_name, email, phone, role FROM users WHERE user_id = ? AND role IN ('officer', 'technician')");
        $stmt->bind_param("i", $edit_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row !== null) {
            $old = [
                "user_id" => $row["user_id"],
                "name"    => $row["full_name"],
                "email"   => $row["email"],
                "phone"   => $row["phone"],
                "role"    => $row["role"]
            ];
        }
    }
}

// Check edit mode
$editing = ($old["user_id"] ?? "") !== "";

// Staff accounts
$staff = $conn->query("SELECT user_id, full_name, email, phone, role, account_status FROM users WHERE role IN ('officer', 'technician') ORDER BY user_id");

$page_title = "User & Role Management";
$active_menu = "users";
include "../includes/admin_header.php";
?>

      <div class="page-title">
        <div>
          <h1>User &amp; Role Management</h1>
          <p class="admin-subtitle">Create, edit, deactivate and reset accounts for officers and technicians</p>
        </div>
      </div>

      <!-- Create / edit form -->
      <div class="box">
        <h2>
          <?php
          if ($editing) {
              echo "Edit staff account (U-" . str_pad($old["user_id"], 3, "0", STR_PAD_LEFT) . ")";
          } else {
              echo "Create staff account";
          }
          ?>
        </h2>

        <form id="userForm" action="admin_users_process.php" method="POST" novalidate>
          <input type="hidden" name="action" value="save">
          <input type="hidden" id="userId" name="user_id" value="<?php echo htmlspecialchars($old["user_id"] ?? ""); ?>">

          <div class="admin-form-grid">
            <div class="form-row">
              <label for="userName">Full name</label>
              <input type="text" id="userName" name="name" placeholder="e.g. Tanvir Hasan"
                     value="<?php echo htmlspecialchars($old["name"] ?? ""); ?>">
              <span class="admin-error" id="userNameError"><?php echo $errors["name"] ?? ""; ?></span>
            </div>

            <div class="form-row">
              <label for="userEmail">Email</label>
              <input type="email" id="userEmail" name="email" placeholder="name@warrantydesk.com"
                     value="<?php echo htmlspecialchars($old["email"] ?? ""); ?>">
              <span class="admin-error" id="userEmailError"><?php echo $errors["email"] ?? ""; ?></span>
            </div>

            <div class="form-row">
              <label for="userPhone">Phone</label>
              <input type="text" id="userPhone" name="phone" placeholder="01712345678"
                     value="<?php echo htmlspecialchars($old["phone"] ?? ""); ?>">
              <span class="admin-error" id="userPhoneError"><?php echo $errors["phone"] ?? ""; ?></span>
            </div>

            <div class="form-row">
              <label for="userRole">Role</label>
              <select id="userRole" name="role">
                <option value="">-- Select role --</option>
                <?php foreach ($role_names as $value => $label): ?>
                  <option value="<?php echo $value; ?>" <?php if (($old["role"] ?? "") == $value) echo "selected"; ?>>
                    <?php echo htmlspecialchars($label); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <span class="admin-error" id="userRoleError"><?php echo $errors["role"] ?? ""; ?></span>
            </div>

            <div class="form-row">
              <label for="userPassword"><?php echo $editing ? "New password (optional)" : "Temporary password"; ?></label>
              <input type="password" id="userPassword" name="password"
                     placeholder="<?php echo $editing ? "Leave empty to keep the old password" : "At least 6 characters"; ?>">
              <span class="admin-error" id="userPasswordError"><?php echo $errors["password"] ?? ""; ?></span>
            </div>
          </div>

          <p class="form-note">Customers register themselves, so only staff accounts are created here.</p>

          <div class="admin-form-buttons">
            <button type="submit" class="btn"><?php echo $editing ? "Update Account" : "Create Account"; ?></button>
            <a href="admin_users.php" class="btn btn-gray">Cancel</a>
          </div>
        </form>
      </div>

      <!-- Staff list -->
      <div class="box">
        <h2>Staff accounts</h2>

        <!-- Search and filters -->
        <div class="admin-toolbar" data-table="usersTable">
          <div class="admin-search-box">
            <input type="text" class="admin-search" data-suggest="users" placeholder="Search by name, email or phone" autocomplete="off">
            <div class="admin-suggest"></div>
          </div>
          <select data-col="4">
            <option value="">All roles</option>
            <option value="Sales &amp; Warranty Officer">Sales &amp; Warranty Officer</option>
            <option value="Service Technician">Service Technician</option>
          </select>
          <select data-col="5">
            <option value="">All status</option>
            <option value="Active">Active</option>
            <option value="Deactivated">Deactivated</option>
          </select>
        </div>

        <!-- Staff accounts table -->
        <div class="table-wrap">
          <table id="usersTable">
            <thead>
              <tr>
                <th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($user = $staff->fetch_assoc()): ?>
                <?php $is_active = ($user["account_status"] == "active"); ?>
                <tr>
                  <td>U-<?php echo str_pad($user["user_id"], 3, "0", STR_PAD_LEFT); ?></td>
                  <td><?php echo htmlspecialchars($user["full_name"]); ?></td>
                  <td><?php echo htmlspecialchars($user["email"]); ?></td>
                  <td><?php echo htmlspecialchars($user["phone"]); ?></td>
                  <td><?php echo htmlspecialchars($role_names[$user["role"]]); ?></td>
                  <td>
                    <?php if ($is_active): ?>
                      <span class="badge badge-active">Active</span>
                    <?php else: ?>
                      <span class="badge admin-badge-inactive">Deactivated</span>
                    <?php endif; ?>
                  </td>
                  <td class="admin-actions">
                    <a href="admin_users.php?edit=<?php echo $user["user_id"]; ?>" class="btn btn-small">Edit</a>

                    <form action="admin_users_process.php" method="POST"
                          onsubmit="return confirm('Reset the password of this account?');">
                      <input type="hidden" name="action" value="reset">
                      <input type="hidden" name="user_id" value="<?php echo $user["user_id"]; ?>">
                      <button type="submit" class="btn btn-small btn-gray">Reset Password</button>
                    </form>

                    <form action="admin_users_process.php" method="POST"
                          onsubmit="return confirm('<?php echo $is_active ? "Deactivate" : "Activate"; ?> this account?');">
                      <input type="hidden" name="action" value="toggle">
                      <input type="hidden" name="user_id" value="<?php echo $user["user_id"]; ?>">
                      <button type="submit" class="btn btn-small <?php if ($is_active) echo "admin-btn-danger"; ?>">
                        <?php echo $is_active ? "Deactivate" : "Activate"; ?>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>

<?php include "../includes/admin_footer.php"; ?>