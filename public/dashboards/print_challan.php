<?php
/**
 * print_challan.php - HiSUP Standard 3-Copy Bank Fee Challan
 * Dynamic, secure, and auto-optimized for A4 landscape printing.
 */
session_start();
require_once('../../config/db.php');

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    die("Unauthorized access session.");
}

try {
    // Fetch Student and Latest Financial Balance (Safeguarded fallback for registration numbers)
    $stmt = $pdo->prepare("
        SELECT s.student_id, s.full_name, s.current_semester, p.program_name 
        FROM Students s 
        JOIN Programs p ON s.program_id = p.program_id 
        WHERE s.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $student = $stmt->fetch();

    if (!$student) {
        die("Student profile context error.");
    }

    // Creating a clean display registration string using student_id safely
    $display_reg_no = "HITEC-" . str_pad($student['student_id'], 4, '0', STR_PAD_LEFT);

    $stmt = $pdo->prepare("SELECT balance_amount FROM FeePayments WHERE student_id = ? ORDER BY payment_date DESC LIMIT 1");
    $stmt->execute([$student['student_id']]);
    $payment = $stmt->fetch();
    $dues = $payment ? $payment['balance_amount'] : 0;

    if ($dues <= 0) {
        die("No outstanding dues found. Challan cannot be generated.");
    }

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// Configuration details
$bank_name = "Habib Bank Limited (HBL)";
$account_no = "1234-56789012-03";
$issue_date = date('d-M-Y');
$due_date = date('d-M-Y', strtotime('+10 days'));
$challan_no = "HITEC-" . $student['student_id'] . "-" . date('ymd');

// Helper function to render a single copy of the challan matrix
function renderChallanCopy($copy_title, $student, $challan_no, $bank_name, $account_no, $issue_date, $due_date, $dues) {
?>
    <div class="challan-copy">
        <div class="header">
            <h3>HITEC Smart University</h3>
            <div class="copy-tag"><?= $copy_title ?></div>
        </div>
        <p style="font-size: 11px; text-align: center; margin: 2px 0 10px 0;"><strong>Bank Account:</strong> <?= $bank_name ?><br><strong>A/C No:</strong> <?= $account_no ?></p>
        
        <table class="info-table">
            <tr><td><strong>Challan No:</strong></td><td><?= $challan_no ?></td></tr>
            <tr><td><strong>Reg No:</strong></td><td><?= htmlspecialchars($student['reg_no']) ?></td></tr>
            <tr><td><strong>Name:</strong></td><td><?= htmlspecialchars($student['full_name']) ?></td></tr>
            <tr><td><strong>Program:</strong></td><td><?= htmlspecialchars($student['program_name']) ?></td></tr>
            <tr><td><strong>Semester:</strong></td><td>Semester <?= htmlspecialchars($student['current_semester']) ?></td></tr>
            <tr><td><strong>Issue Date:</strong></td><td><?= $issue_date ?></td></tr>
            <tr><td><strong>Due Date:</strong></td><td><strong><?= $due_date ?></strong></td></tr>
        </table>

        <table class="fee-details">
            <thead>
                <tr><th>Description</th><th style="text-align: right;">Amount (PKR)</th></tr>
            </thead>
            <tbody>
                <tr><td>Tuition & Institutional Semester Dues</td><td style="text-align: right;"><?= number_format($dues) ?></td></tr>
                <tr class="total-row"><td>Total Payable Amount:</td><td style="text-align: right;">PKR <?= number_format($dues) ?></td></tr>
            </tbody>
        </table>

        <div style="margin-top: 40px; display: flex; justify-content: space-between; font-size: 11px;">
            <div style="border-top: 1px solid #000; width: 45%; text-align: center; padding-top: 3px;">Bank Officer</div>
            <div style="border-top: 1px solid #000; width: 45%; text-align: center; padding-top: 3px;">Depositor Signature</div>
        </div>
    </div>
<?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Student Fee Challan | HiSUP</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 20px; color: #333; background: #fff; }
        .challan-container { display: flex; justify-content: space-between; gap: 15px; max-width: 1100px; margin: 0 auto; }
        .challan-copy { flex: 1; border: 2px dashed #a0aec0; padding: 15px; border-radius: 8px; background: #fff; position: relative; }
        .header { text-align: center; border-bottom: 2px solid #1a365d; padding-bottom: 5px; margin-bottom: 10px; }
        .header h3 { margin: 0; color: #1a365d; font-size: 16px; text-transform: uppercase; }
        .copy-tag { background: #e2e8f0; display: inline-block; padding: 2px 8px; font-size: 10px; font-weight: bold; text-transform: uppercase; border-radius: 4px; margin-top: 4px; }
        .info-table { width: 100%; font-size: 11px; margin-bottom: 15px; border-collapse: collapse; }
        .info-table td { padding: 4px 2px; vertical-align: top; }
        .fee-details { width: 100%; font-size: 12px; border-collapse: collapse; margin-top: 10px; }
        .fee-details th { background: #1a365d; color: white; padding: 6px; text-align: left; font-size: 11px; }
        .fee-details td { padding: 8px 6px; border-bottom: 1px solid #e2e8f0; }
        .total-row { font-weight: bold; background: #edf2f7; }
        
        /* Print engine rules forcing landscape layout output configuration */
        @media print {
            body { padding: 0; background: none; }
            .challan-copy { border-color: #000; }
            @page { size: A4 landscape; margin: 0.5cm; }
            .no-print { display: none; }
        }
        .print-bar { max-width: 1100px; margin: 0 auto 15px auto; display: flex; justify-content: space-between; align-items: center; background: #f7fafc; padding: 10px 15px; border-radius: 8px; border: 1px solid #e2e8f0; }
        .btn { background: #1a365d; color: white; padding: 8px 16px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 13px; }
    </style>
</head>
<body>

    <div class="print-bar no-print">
        <span style="font-size: 14px; color: #4a5568;">Challan Invoice System Ready</span>
        <div>
            <button onclick="window.print()" class="btn">Click to Print Invoice</button>
        </div>
    </div>

    <div class="challan-container">
        <?php renderChallanCopy("Bank Copy", $student, $challan_no, $bank_name, $account_no, $issue_date, $due_date, $dues); ?>
        <?php renderChallanCopy("University Copy", $student, $challan_no, $bank_name, $account_no, $issue_date, $due_date, $dues); ?>
        <?php renderChallanCopy("Student Copy", $student, $challan_no, $bank_name, $account_no, $issue_date, $due_date, $dues); ?>
    </div>

    <script>
        // Trigger print utility dialogue window immediately upon pipeline completion
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 300);
        }
    </script>
</body>
</html>