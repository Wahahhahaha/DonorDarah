<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
        }

        .header img {
            height: 70px;
            margin-bottom: 5px;
        }

        .summary {
            margin-bottom: 20px;
        }

        .summary p {
            margin: 3px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f0f0f0;
        }

        .right {
            text-align: right;
        }
    </style>
</head>
<body onload="window.print()">
    <div class="header">
        <img src="<?= asset('storage/' . $system->systemlogo) ?>" alt="Logo">
        <div><?= $system->systemname ?></div>
        <h2>Financial Report</h2>
        <div>Period: <?= $report['label'] ?></div>
    </div>

    <div class="summary">
        <p><strong>Total Income:</strong> Rp<?= number_format($report['income'], 0, ',', '.') ?></p>
        <p><strong>Total Expenses:</strong> Rp<?= number_format($report['expense'], 0, ',', '.') ?></p>
        <p><strong>Net Balance:</strong> Rp<?= number_format($report['net'], 0, ',', '.') ?></p>
    </div>

    <h3>Income</h3>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Description</th>
                <th class="right">Amount (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($report['income_details'])) { ?>
                <?php foreach ($report['income_details'] as $row) { ?>
                    <tr>
                        <td><?= $row['date'] ?></td>
                        <td><?= $row['description'] ?></td>
                        <td class="right">Rp<?= number_format($row['amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php } ?>
                <tr>
                    <td colspan="2" class="right"><strong>Total Income</strong></td>
                    <td class="right"><strong>Rp<?= number_format($report['income'], 0, ',', '.') ?></strong></td>
                </tr>
            <?php } else { ?>
                <tr>
                    <td colspan="3" class="right">No income data for selected period.</td>
                </tr>
            <?php } ?>
        </tbody>
    </table>

    <h3>Outcome</h3>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Event</th>
                <th class="right">Outcome (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($report['outcome_details'])) { ?>
                <?php foreach ($report['outcome_details'] as $row) { ?>
                    <tr>
                        <td><?= $row['date'] ?></td>
                        <td><?= $row['name'] ?></td>
                        <td class="right">Rp<?= number_format($row['amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php } ?>
                <tr>
                    <td colspan="2" class="right"><strong>Total Outcome</strong></td>
                    <td class="right"><strong>Rp<?= number_format($report['expense'], 0, ',', '.') ?></strong></td>
                </tr>
            <?php } else { ?>
                <tr>
                    <td colspan="3" class="right">No outcome data for selected period.</td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</body>
</html>
