<?php
session_start();
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
}
?>
<!DOCTYPE html>
<div class="admin-layout">
    <?php require __DIR__ . '/sidebar.php'; ?>


    </main>
</div>
<script>
            type: 'bar',
            data: {
                datasets: [{
                    label: 'Sales (RM)',
                }]
        });
    });
