<?php
/**
 * finance_router.php - Fragment Router for Finance Portal
 */
session_start();
require_once('../../config/db.php');

$section = $_GET['render'] ?? 'overview';

switch ($section) {
    case 'overview':
        // 1. Fetch Aggregates
        $stmt = $pdo->query("SELECT SUM(amount_paid) as total_paid, SUM(balance_amount) as total_due FROM FeePayments");
        $aggregates = $stmt->fetch();
        
        $stmt = $pdo->query("SELECT COUNT(DISTINCT student_id) FROM FeePayments WHERE balance_amount > 0");
        $defaulterCount = $stmt->fetchColumn();

        ?>
        <section class="stats-grid">
            <div class="card accent-success">
                <h3>Total Collection</h3>
                <div class="value">PKR <?= number_format($aggregates['total_paid'] ?: 0) ?></div>
                <p style="font-size: 0.75rem; color: var(--success); margin-top: 0.5rem;"><i class="fas fa-arrow-up"></i> Live Tracking</p>
            </div>
            <div class="card accent-maroon">
                <h3>Outstanding</h3>
                <div class="value">PKR <?= number_format($aggregates['total_due'] ?: 0) ?></div>
                <p style="font-size: 0.75rem; color: var(--danger); margin-top: 0.5rem;"><i class="fas fa-exclamation-circle"></i> Requires attention</p>
            </div>
            <div class="card accent-gold">
                <h3>Defaulter Count</h3>
                <div class="value"><?= number_format($defaulterCount ?: 0) ?></div>
                <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.5rem;">Total students with dues</p>
            </div>
        </section>

        <section class="data-table-container">
            <div class="table-header">
                <h2>Fee Defaulters Summary</h2>
                <button class="btn btn-secondary" style="font-size: 0.8rem;" onclick="loadSection('defaulters')">View Full List</button>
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
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT s.full_name, s.reg_number, p.program_name, fp.balance_amount 
                                       FROM FeePayments fp
                                       JOIN Students s ON fp.student_id = s.student_id
                                       JOIN Programs p ON s.program_id = p.program_id
                                       WHERE fp.balance_amount > 0
                                       ORDER BY fp.balance_amount DESC LIMIT 5");
                    $rows = $stmt->fetchAll();
                    if ($rows): foreach ($rows as $row): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
                            <td><?= htmlspecialchars($row['reg_number']) ?></td>
                            <td><?= htmlspecialchars($row['program_name']) ?></td>
                            <td style="color: var(--danger); font-weight: 700;">PKR <?= number_format($row['balance_amount']) ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="4" style="text-align:center;">No defaulters found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
        <?php
        break;

    case 'defaulters':
        ?>
        <div class="data-table-container">
            <div class="table-header">
                <h2>Complete Defaulters List</h2>
                <div style="display: flex; gap: 1rem;">
                    <button class="btn btn-secondary" style="font-size: 0.8rem;"><i class="fas fa-envelope"></i> Notify All</button>
                    <button class="btn btn-primary" style="font-size: 0.8rem;"><i class="fas fa-file-export"></i> Export CSV</button>
                </div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Registration #</th>
                        <th>Full Name</th>
                        <th>Program</th>
                        <th>Total Outstanding</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT s.full_name, s.reg_number, p.program_name, SUM(fp.balance_amount) as total_due 
                                       FROM FeePayments fp
                                       JOIN Students s ON fp.student_id = s.student_id
                                       JOIN Programs p ON s.program_id = p.program_id
                                       WHERE fp.balance_amount > 0
                                       GROUP BY s.student_id, s.full_name, s.reg_number, p.program_name
                                       ORDER BY total_due DESC");
                    $defaulters = $stmt->fetchAll();
                    foreach ($defaulters as $d): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($d['reg_number']) ?></strong></td>
                            <td><?= htmlspecialchars($d['full_name']) ?></td>
                            <td><?= htmlspecialchars($d['program_name']) ?></td>
                            <td style="color: var(--danger); font-weight: 700;">PKR <?= number_format($d['total_due']) ?></td>
                            <td><button class="btn" style="padding: 0.25rem 0.75rem; font-size: 0.7rem; background: #fff5f5; color: var(--danger);">Block ID Card</button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        break;

    default:
        echo "<div class='card' style='text-align:center; padding: 4rem;'><h2>Coming Soon</h2><p>This module is currently under development.</p></div>";
        break;
}
?>
