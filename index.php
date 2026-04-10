<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Expense Tracker</title>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="brand">
            <i class="ph-fill ph-wallet"></i>
            <span>TrackMate</span>
        </div>
        <ul class="nav-links">
            <li class="nav-item active" data-view="dashboard"><a href="#" onclick="app.switchView('dashboard')"><i class="ph ph-squares-four"></i> Dashboard</a></li>
            <li class="nav-item" data-view="transactions"><a href="#" onclick="app.switchView('transactions')"><i class="ph ph-receipt"></i> Transactions</a></li>
            <li class="nav-item" data-view="budgets"><a href="#" onclick="app.switchView('budgets')"><i class="ph ph-target"></i> Budgets</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="header">
            <div class="title">
                <h1 id="page-title">Overview</h1>
                <p id="page-desc">Welcome back! Here's your financial summary.</p>
            </div>
            <button class="btn-primary" onclick="app.openModal()">
                <i class="ph ph-plus"></i> Add Expense
            </button>
        </div>

        <!-- Dashboard View -->
        <div id="view-dashboard" class="view active">
            <div class="dashboard-grid">
                <!-- Summary Stats & AI -->
                <div class="col-span-4" style="display: flex; flex-direction: column; gap: 1.5rem;">
                    <div class="card">
                        <div class="card-header">
                            <span class="card-title">This Month</span>
                            <i class="ph ph-calendar-blank text-muted"></i>
                        </div>
                        <div class="stat-value">
                            <span class="stat-currency">₹</span><span id="monthly-total">0.00</span>
                        </div>
                        <div class="stat-desc">
                            Projected end of month: ₹<span id="projected-total">0.00</span>
                        </div>
                    </div>

                    <div class="card ai-insights-box" style="flex: 1;">
                        <div class="card-header">
                            <span class="card-title" style="color: #c4b5fd;"><i class="ph-fill ph-sparkle"></i> AI Insights</span>
                            <button class="text-btn" onclick="app.generateInsights()">Refresh <i class="ph ph-arrows-clockwise"></i></button>
                        </div>
                        <div id="ai-insights-content">
                            <ul class="insights-list" id="insights-list">
                                <li>Loading insights...</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Budgets -->
                <div class="card col-span-8">
                    <div class="card-header">
                        <span class="card-title">Budget Health</span>
                    </div>
                    <div id="budgets-container" style="display: grid; grid-template-columns: 1fr 1fr; gap: 0 1.5rem;">
                        <!-- Budgets injected here -->
                    </div>
                </div>
                
                <!-- Charts Row -->
                <div class="card col-span-4">
                    <div class="card-header">
                        <span class="card-title">Category Breakdown</span>
                    </div>
                    <div>
                        <canvas id="donutChart" height="250"></canvas>
                    </div>
                </div>

                <div class="card col-span-8">
                    <div class="card-header">
                        <span class="card-title">Spending Trend</span>
                    </div>
                    <div>
                        <canvas id="lineChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transactions View -->
        <div id="view-transactions" class="view">
            <div class="card">
                <div class="card-header" style="flex-direction:row;justify-content:space-between; align-items:flex-end;">
                    <span class="card-title">All Transactions</span>
                    <!-- Filter -->
                    <div style="display:flex; gap:1rem;">
                        <div>
                            <label style="display:block;font-size:0.8rem;color:var(--text-muted);margin-bottom:0.2rem;">Month</label>
                            <input type="month" id="filter-month" class="form-control" style="padding:0.4rem; font-size:0.9rem;" onchange="app.loadAllTransactions()">
                        </div>
                    </div>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="all-transactions-tbody">
                            <!-- Rows injected here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Budgets View -->
        <div id="view-budgets" class="view">
            <div class="card" style="max-width: 600px;">
                <div class="card-header">
                    <span class="card-title">Set Monthly Budgets</span>
                </div>
                <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom: 2rem;">
                    Update your limits for the current month. The app will warn you when you reach 80% and block new transactions at 100%.
                </p>
                <div id="budget-edit-list">
                    <!-- Budgets loaded here -->
                </div>
            </div>
        </div>
    </main>

    <!-- Add Expense Modal -->
    <div class="modal-overlay" id="expense-modal">
        <div class="modal">
            <div class="modal-header">
                <h2>Add New Expense</h2>
            </div>
            <form id="expense-form">
                <div class="form-group">
                    <label>Amount (₹)</label>
                    <input type="number" step="0.01" id="amount" class="form-control" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select id="category" class="form-control" required>
                        <!-- Loaded dynamically -->
                    </select>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" id="date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Note</label>
                    <input type="text" id="note" class="form-control" placeholder="What was this for?">
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-secondary" onclick="app.closeModal()">Cancel</button>
                    <button type="submit" class="btn-primary">Save Expense</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notifications Placeholder -->
    <div class="toast-container" id="toast-container"></div>

    <script src="js/charts.js"></script>
    <script src="js/app.js"></script>
</body>
</html>
