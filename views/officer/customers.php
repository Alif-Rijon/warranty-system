<?php require __DIR__ . "/../layouts/officer_top.php"; ?>

      <div class="page-title">
        <h1>Customers</h1>
      </div>

      <div class="box">
        <form class="officer-toolbar" onsubmit="searchCustomer(); return false;">
          <input type="text" id="q" placeholder="Search by name, phone, email or ID">
          <button type="button" class="btn" onclick="searchCustomer()">Search</button>
        </form>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Address</th>
                <th>Warranties</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $customers->fetch_assoc()): ?>
              <tr>
                <td><?php echo customerCode($row["id"]); ?></td>
                <td><?php echo htmlspecialchars($row["name"]); ?></td>
                <td><?php echo htmlspecialchars($row["phone"]); ?></td>
                <td><?php echo htmlspecialchars($row["email"]); ?></td>
                <td><?php echo htmlspecialchars($row["address"]); ?></td>
                <td><?php echo $row["total"]; ?></td>
                <td><a href="index.php?page=officer_register_warranty&customer=<?php echo $row["id"]; ?>" class="btn btn-small">Register Warranty</a></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

        <p class="officer-link">Showing the first 10 customers. Use the search box to find any customer (the result appears below without reloading the page). Customers create their own account. Use "Register Warranty" to link a purchase to a customer.</p>
      </div>

      <!-- Search result (filled by JavaScript: searchCustomer() in js/officer.js) -->
      <div id="searchResult"></div>

<?php require __DIR__ . "/../layouts/officer_bottom.php"; ?>
