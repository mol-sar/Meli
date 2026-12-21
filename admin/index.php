<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

requireAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Meli Admin</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <style>
        /* Dashboard-only styles, prefixed with dash- so they never clash with admin.css */
        .dash-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: flex-end;
        }
        .dash-filters label {
            display: block;
            font-size: 0.85rem;
            margin-bottom: 0.25rem;
        }
        .dash-filters input,
        .dash-filters select {
            padding: 0.45rem 0.6rem;
            min-width: 150px;
        }
        .dash-filters button {
            padding: 0.5rem 1.1rem;
            background: #6D0808;
            color: #F7F4E8;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .dash-filters button.dash-reset {
            background: transparent;
            color: #6D0808;
            border: 1px solid #6D0808;
        }

        .dash-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .dash-stat-label {
            font-size: 0.85rem;
            color: #6b5a5a;
        }
        .dash-stat-value {
            font-size: 1.7rem;
            font-weight: 700;
            color: #6D0808;
            margin-top: 0.25rem;
        }

        .dash-charts {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(380px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .dash-chart-box {
            position: relative;
            height: 280px;
        }
        .dash-low {
            color: #9E1B1B;
            font-weight: 700;
        }
        .dash-error {
            display: none;
            margin-bottom: 1rem;
            padding: 0.75rem 1rem;
            background: #fdf2f2;
            border: 1px solid #e4b7b7;
            color: #7b1818;
        }
        .dash-muted {
            color: #6b5a5a;
        }
        .dash-loading {
            opacity: 0.55;
            transition: opacity 0.15s ease;
        }
    </style>
</head>

<body>

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main" id="dashboard">

        <div class="admin-header">
            <h1>Dashboard</h1>
            <p>Sales and stock overview for Meli. Filters update the data without reloading the page.</p>
        </div>

        <div class="dash-error" id="dashError"></div>

        <!-- Filters -->
        <div class="admin-card">
            <form class="dash-filters" id="filterForm">
                <div>
                    <label for="start">From</label>
                    <input type="date" id="start" name="start">
                </div>
                <div>
                    <label for="end">To</label>
                    <input type="date" id="end" name="end">
                </div>
                <div>
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="">All categories</option>
                    </select>
                </div>
                <div>
                    <label for="status">Order status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
                    </select>
                </div>
                <button type="button" class="dash-reset" id="resetBtn">Reset filters</button>
            </form>
        </div>

        <!-- Summary cards -->
        <div class="dash-stats">
            <div class="admin-card">
                <div class="dash-stat-label">Total sales</div>
                <div class="dash-stat-value">RM <span id="sales">0.00</span></div>
            </div>
            <div class="admin-card">
                <div class="dash-stat-label">Transactions</div>
                <div class="dash-stat-value" id="transactions">0</div>
            </div>
            <div class="admin-card">
                <div class="dash-stat-label">Members</div>
                <div class="dash-stat-value" id="members">0</div>
            </div>
            <div class="admin-card">
                <div class="dash-stat-label">Products</div>
                <div class="dash-stat-value" id="products">0</div>
            </div>
        </div>

        <!-- Charts -->
        <div class="dash-charts">
            <div class="admin-card">
                <h2>Sales over time</h2>
                <div class="dash-chart-box"><canvas id="timeChart"></canvas></div>
            </div>
            <div class="admin-card">
                <h2>Sales by category</h2>
                <div class="dash-chart-box"><canvas id="categoryChart"></canvas></div>
            </div>
            <div class="admin-card">
                <h2>Orders by status</h2>
                <div class="dash-chart-box"><canvas id="statusChart"></canvas></div>
            </div>
            <div class="admin-card">
                <h2>Top-selling products</h2>
                <div class="dash-chart-box"><canvas id="topChart"></canvas></div>
            </div>
        </div>

        <!-- Low stock -->
        <div class="admin-card">
            <h2>Low-stock products <span class="dash-muted" id="lowStockNote"></span></h2>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Size</th>
                            <th>Stock type</th>
                            <th>Quantity left</th>
                        </tr>
                    </thead>
                    <tbody id="lowStockBody">
                        <tr><td colspan="6">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<script>
(function () {
    const API_URL = 'api/dashboard-data.php';
    const form = document.getElementById('filterForm');
    const dashboard = document.getElementById('dashboard');
    const errorBox = document.getElementById('dashError');
    const charts = {};
    let optionsFilled = false;

    // Meli palette (maroon family) for charts
    const COLORS = ['#6D0808', '#9E1B1B', '#C4553F', '#D9A441', '#7A6A3A', '#2D0000', '#B58B6B'];

    const money = (n) => Number(n).toLocaleString('en-MY', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    // Create or replace a chart
    function drawChart(key, canvasId, config) {
        if (charts[key]) {
            charts[key].destroy();
        }
        config.options = Object.assign({
            responsive: true,
            maintainAspectRatio: false
        }, config.options || {});
        charts[key] = new Chart(document.getElementById(canvasId), config);
    }

    function fillSelect(select, items, valueKey, labelKey) {
        items.forEach((item) => {
            const opt = document.createElement('option');
            opt.value = valueKey ? item[valueKey] : item;
            opt.textContent = labelKey ? item[labelKey] : item;
            select.appendChild(opt);
        });
    }

    function renderLowStock(rows, limit) {
        const body = document.getElementById('lowStockBody');
        body.replaceChildren();
        document.getElementById('lowStockNote').textContent = '(' + limit + ' or fewer left)';

        if (rows.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 6;
            td.textContent = 'No low-stock products.';
            tr.appendChild(td);
            body.appendChild(tr);
            return;
        }

        rows.forEach((row) => {
            const tr = document.createElement('tr');
            const cells = [
                row.product_id,
                row.product_name,
                row.category_name || '-',
                row.size_label || '-',
                row.stock_category,
                row.stock_quantity
            ];
            cells.forEach((value, i) => {
                const td = document.createElement('td');
                td.textContent = value;   
                if (i === 5) td.className = 'dash-low';
                tr.appendChild(td);
            });
            body.appendChild(tr);
        });
    }

    function render(data) {
        // Cards
        document.getElementById('sales').textContent = money(data.summary.totalSales);
        document.getElementById('transactions').textContent = data.summary.transactions;
        document.getElementById('members').textContent = data.summary.members;
        document.getElementById('products').textContent = data.summary.products;

        // Fill the dropdowns once, so the selected values survive later updates
        if (!optionsFilled) {
            fillSelect(document.getElementById('category'), data.filters.categories, 'category_id', 'category_name');
            fillSelect(document.getElementById('status'), data.filters.statuses);
            optionsFilled = true;
        }

        // 1. Sales over time
        drawChart('time', 'timeChart', {
            type: 'line',
            data: {
                labels: data.salesOverTime.map((r) => r.day),
                datasets: [{
                    label: 'Sales (RM)',
                    data: data.salesOverTime.map((r) => Number(r.total)),
                    borderColor: '#6D0808',
                    backgroundColor: 'rgba(109, 8, 8, 0.12)',
                    fill: true,
                    tension: 0.25
                }]
            },
            options: { plugins: { legend: { display: false } } }
        });

        // 2. Sales by category
        drawChart('category', 'categoryChart', {
            type: 'bar',
            data: {
                labels: data.salesByCategory.map((r) => r.category),
                datasets: [{
                    label: 'Sales (RM)',
                    data: data.salesByCategory.map((r) => Number(r.total)),
                    backgroundColor: '#6D0808'
                }]
            },
            options: { plugins: { legend: { display: false } } }
        });

        // 3. Orders by status
        drawChart('status', 'statusChart', {
            type: 'doughnut',
            data: {
                labels: data.ordersByStatus.map((r) => r.status),
                datasets: [{
                    data: data.ordersByStatus.map((r) => Number(r.total)),
                    backgroundColor: COLORS
                }]
            },
            options: { plugins: { legend: { position: 'bottom' } } }
        });

        // 4. Top-selling products
        drawChart('top', 'topChart', {
            type: 'bar',
            data: {
                labels: data.topProducts.map((r) => r.product),
                datasets: [{
                    label: 'Units sold',
                    data: data.topProducts.map((r) => Number(r.units)),
                    backgroundColor: '#9E1B1B'
                }]
            },
            options: { indexAxis: 'y', plugins: { legend: { display: false } } }
        });

        renderLowStock(data.lowStock, data.lowStockLimit);
    }

    
    async function loadDashboard() {
        const params = new URLSearchParams(new FormData(form));
        dashboard.classList.add('dash-loading');
        errorBox.style.display = 'none';

        try {
            const response = await fetch(API_URL + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await response.json();

            if (!response.ok || data.error) {
                throw new Error(data.error || 'Request failed.');
            }
            render(data);
        } catch (err) {
            errorBox.textContent = 'Could not load dashboard data. ' + err.message;
            errorBox.style.display = 'block';
        } finally {
            dashboard.classList.remove('dash-loading');
        }
    }

    
    form.addEventListener('change', loadDashboard);
    form.addEventListener('submit', (e) => e.preventDefault());

    document.getElementById('resetBtn').addEventListener('click', () => {
        form.reset();
        loadDashboard();
    });

    loadDashboard();
})();
</script>

</body>
</html>