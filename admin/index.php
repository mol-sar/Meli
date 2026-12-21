<?php
session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}
?>
<!DOCTYPE html>
<link rel="stylesheet" href="../assets/css/admin.css">
<div class="admin-layout">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="admin-main">
        <h1>Dashboard</h1>
        <div class="admin-card">Total Sales: RM <span id="sales">0</span></div>

        <input type="date" id="start">
        <input type="date" id="end">
        <div class="admin-card"><canvas id="categoryChart"></canvas></div>

        <!-- TODO: 3 more cards, 2 filters, 3 charts, low stock table -->
    </main>
</div>
<script>
   fetch('api/dashboard-data.php')
    .then(response => response.json())
    .then(data => {
        new Chart(document.getElementById('categoryChart'), {
            type: 'bar',
            data: {
                labels: data.salesByCategory.map(row => row.category),
                datasets: [{
                    label: 'Sales (RM)',
                    data: data.salesByCategory.map(row => row.total)
                }]
            }
        });
    });
</script>