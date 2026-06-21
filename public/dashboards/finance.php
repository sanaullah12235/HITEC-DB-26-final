<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance Dashboard | HiSUP</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>HiSUP</h2>
                <small>Finance Hub</small>
            </div>
            <nav class="sidebar-menu">
                <a href="#" class="menu-item active" data-section="overview"><i class="fas fa-chart-pie"></i> <span>Fee Analytics</span></a>
                <a href="#" class="menu-item" data-section="defaulters"><i class="fas fa-users-slash"></i> <span>Defaulters</span></a>
                <a href="#" class="menu-item" data-section="structures"><i class="fas fa-file-invoice-dollar"></i> <span>Structures</span></a>
                <a href="#" class="menu-item" data-section="payments"><i class="fas fa-receipt"></i> <span>Payments</span></a>
                <a href="#" class="menu-item" data-section="settings"><i class="fas fa-cog"></i> <span>Settings</span></a>
            </nav>
            <div class="sidebar-footer">
                <a href="#" id="logoutBtn" class="menu-item" style="color: #feb2b2;"><i class="fas fa-sign-out-alt"></i> <span>Sign Out</span></a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="header">
                <div>
                    <h1 id="page-title">Financial Control</h1>
                    <p id="page-desc">Monitoring revenue streams and payment compliance</p>
                </div>
                <div class="user-profile">
                    <button class="btn btn-primary"><i class="fas fa-print"></i> Daily Report</button>
                    <img src="https://ui-avatars.com/api/?name=Finance&background=2c5282&color=fff" alt="Finance" style="width: 40px; border-radius: 50%;">
                </div>
            </header>

            <div id="dashboard-viewport">
                <!-- Initial Overview Content -->
                <section class="stats-grid">
                    <div class="card accent-success">
                        <h3>Total Collection</h3>
                        <div class="value" id="totalCollection">PKR 0</div>
                        <p style="font-size: 0.75rem; color: var(--success); margin-top: 0.5rem;"><i class="fas fa-arrow-up"></i> Live Tracking</p>
                    </div>
                    <div class="card accent-maroon">
                        <h3>Outstanding</h3>
                        <div class="value" id="totalOutstanding">PKR 0</div>
                        <p style="font-size: 0.75rem; color: var(--danger); margin-top: 0.5rem;"><i class="fas fa-exclamation-circle"></i> Requires attention</p>
                    </div>
                    <div class="card accent-gold">
                        <h3>Defaulter Count</h3>
                        <div class="value" id="defaulterCount">0</div>
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.5rem;">Total students with dues</p>
                    </div>
                </section>

                <section class="data-table-container">
                    <div class="table-header">
                        <h2>Fee Defaulters Summary</h2>
                        <button class="btn btn-secondary" style="font-size: 0.8rem;" data-section="defaulters">View Full List</button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Reg No.</th>
                                <th>Program</th>
                                <th>Outstanding</th>
                            </tr>
                        </thead>
                        <tbody id="defaultersSummaryBody">
                            <tr><td colspan="4" style="text-align:center; padding: 2rem;">Loading data from Supabase...</td></tr>
                        </tbody>
                    </table>
                </section>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
    <script src="../assets/js/dashboard.js"></script>
</body>
</html>
