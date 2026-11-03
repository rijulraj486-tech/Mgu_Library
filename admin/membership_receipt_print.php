<?php

require_once dirname(__DIR__) . '/config/session_helper.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/membership_admin_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    mgu_require_session();
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: manage_memberships.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$member_id = (int) ($_GET['id'] ?? 0);
$member = fetch_membership_by_id($pdo, $member_id);
if (!$member) {
    exit('Membership record not found.');
}

$receipt = membership_receipt_normalize($_POST, $member);
$errors = membership_receipt_required_errors($receipt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Fee Receipt</title>
    <style>
        @page {
            size: 185mm 112mm;
            margin: 4mm;
        }

        body {
            margin: 0;
            background: #eef2f7;
            color: #1f2937;
            font-family: "Times New Roman", Georgia, serif;
        }

        .print-shell {
            max-width: 920px;
            margin: 0 auto;
            padding: 20px;
        }

        .print-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .print-toolbar a,
        .print-toolbar button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 16px;
            border-radius: 10px;
            border: 1px solid #cfd8e3;
            background: #fff;
            color: #102743;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }

        .receipt-sheet {
            width: 185mm;
            min-height: 112mm;
            margin: 0 auto;
            padding: 5mm 6mm;
            background: #fff;
            box-shadow: 0 20px 46px -34px rgba(15, 23, 42, 0.35);
            box-sizing: border-box;
        }

        .receipt-frame {
            height: 100%;
            border: 1.5px solid #555;
            padding: 10px 12px;
            box-sizing: border-box;
        }

        .receipt-header {
            display: grid;
            grid-template-columns: 1fr 1.05fr;
            gap: 12px;
            align-items: center;
            margin-bottom: 10px;
        }

        .receipt-title {
            text-align: center;
        }

        .receipt-title h1 {
            margin: 0 0 4px;
            font-size: 18px;
            letter-spacing: 0.04em;
        }

        .receipt-title p {
            margin: 1px 0;
            font-size: 10px;
        }

        .receipt-banner {
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #666;
            padding: 6px 8px;
            text-align: center;
            font-weight: 700;
            letter-spacing: 0.04em;
            font-size: 10px;
        }

        .receipt-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 14px;
            margin-bottom: 12px;
        }

        .field-line {
            display: flex;
            align-items: baseline;
            gap: 6px;
            min-height: 18px;
        }

        .field-line.full {
            grid-column: 1 / -1;
        }

        .field-label {
            white-space: nowrap;
            font-size: 10px;
        }

        .field-value {
            flex: 1;
            min-height: 14px;
            border-bottom: 1px dotted #4b5563;
            padding: 0 3px 1px;
            font-size: 10px;
            word-break: break-word;
        }

        .amount-line {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 84px;
            gap: 10px;
            align-items: end;
        }

        .receipt-footer {
            margin-top: 16px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 28px;
        }

        .signature-block {
            padding-top: 12px;
            border-top: 1px solid #4b5563;
            text-align: center;
            min-height: 24px;
            font-size: 10px;
        }

        .receipt-note {
            margin-top: 10px;
            color: #6b7280;
            font-size: 8px;
            text-align: center;
        }

        .error-card {
            max-width: 720px;
            margin: 32px auto;
            padding: 24px;
            background: #fff;
            border: 1px solid #f0c3c3;
            border-radius: 16px;
            box-shadow: 0 20px 42px -34px rgba(15, 23, 42, 0.28);
        }

        @media print {
            body {
                background: #fff;
            }

            .print-shell {
                max-width: none;
                padding: 0;
            }

            .print-toolbar {
                display: none;
            }

            .receipt-sheet {
                width: auto;
                min-height: auto;
                box-shadow: none;
                margin: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>
<?php if ($errors): ?>
    <div class="error-card">
        <h2>Receipt Details Missing</h2>
        <p>Please complete these receipt fields before printing:</p>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
        <div class="print-toolbar">
            <button type="button" onclick="window.close()">Close</button>
        </div>
    </div>
<?php else: ?>
    <div class="print-shell">
        <div class="print-toolbar">
            <button type="button" onclick="window.print()">Print Receipt</button>
            <a href="edit_membership.php?id=<?php echo (int) $member['id']; ?>">Back To Manage Member</a>
        </div>

        <div class="receipt-sheet">
            <div class="receipt-frame">
                <div class="receipt-header">
                    <div class="receipt-title">
                        <h1>MAHATMA GANDHI UNIVERSITY</h1>
                        <p><strong>FORM 5</strong></p>
                        <p>Form T.R. 5</p>
                        <p>[See Rule 90(a)]</p>
                    </div>
                    <div class="receipt-banner">ACKNOWLEDGEMENT FOR RECEIPT OF MONEY</div>
                </div>

                <div class="receipt-grid">
                    <div class="field-line">
                        <span class="field-label">Book No.</span>
                        <span class="field-value"><?php echo htmlspecialchars($receipt['book_no']); ?></span>
                    </div>
                    <div class="field-line">
                        <span class="field-label">Office of</span>
                        <span class="field-value"><?php echo htmlspecialchars($receipt['office_of']); ?></span>
                    </div>

                    <div class="field-line">
                        <span class="field-label">Receipt No.</span>
                        <span class="field-value"><?php echo htmlspecialchars($receipt['receipt_no']); ?></span>
                    </div>
                    <div class="field-line">
                        <span class="field-label">Station</span>
                        <span class="field-value"><?php echo htmlspecialchars($receipt['station']); ?></span>
                    </div>

                    <div class="field-line full">
                        <span class="field-label">Date</span>
                        <span class="field-value"><?php echo htmlspecialchars($receipt['receipt_date']); ?></span>
                    </div>

                    <div class="field-line full amount-line">
                        <div class="field-line">
                            <span class="field-label">Received from</span>
                            <span class="field-value"><?php echo htmlspecialchars($receipt['received_from']); ?></span>
                        </div>
                        <div class="field-line">
                            <span class="field-label">Rs.</span>
                            <span class="field-value"><?php echo htmlspecialchars($receipt['amount']); ?></span>
                        </div>
                    </div>

                    <div class="field-line full">
                        <span class="field-label">(Rupees</span>
                        <span class="field-value"><?php echo htmlspecialchars($receipt['amount_words']); ?></span>
                        <span class="field-label">)</span>
                    </div>

                    <div class="field-line full">
                        <span class="field-label">on account of</span>
                        <span class="field-value"><?php echo htmlspecialchars($receipt['on_account_of']); ?></span>
                    </div>

                    <div class="field-line">
                        <span class="field-label">and credited to cash book page No.</span>
                        <span class="field-value"><?php echo htmlspecialchars($receipt['cash_book_page_no']); ?></span>
                    </div>
                    <div class="field-line">
                        <span class="field-label">Item No.</span>
                        <span class="field-value"><?php echo htmlspecialchars($receipt['item_no']); ?></span>
                    </div>

                    <div class="field-line full">
                        <span class="field-label">on</span>
                        <span class="field-value"><?php echo htmlspecialchars($receipt['receipt_on']); ?></span>
                    </div>
                </div>

                <div class="receipt-footer">
                    <div class="signature-block">
                        <?php echo htmlspecialchars($receipt['cashier_or_accountant']); ?><br>
                        <strong>Cashier or Accountant</strong>
                    </div>
                    <div class="signature-block">
                        <?php echo htmlspecialchars($receipt['head_of_office']); ?><br>
                        <strong>Head of Office</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
    window.addEventListener('load', function () {
        setTimeout(function () {
            window.print();
        }, 250);
    });
    </script>
<?php endif; ?>
</body>
</html>
