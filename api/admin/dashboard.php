<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
require ROOT_PATH . '/includes/admin.php';

/** Dashboard data endpoint. Keep this file JSON-only; the dashboard page is admin/dashboard.php. */
api('Admin', [
    'GET' => function (array $in): array {
        $stats = q("SELECT
            COUNT(*) AS TotalTrips,
            SUM(Status = 'Success') AS SuccessTrips,
            SUM(Status = 'Pending') AS PendingTrips,
            SUM(Status = 'In Progress') AS InProgressTrips,
            SUM(Status = 'Cancelled') AS CancelledTrips
            FROM wavedata")->fetch() ?: [];

        $drivers = q("SELECT
            COUNT(*) AS TotalDrivers,
            COALESCE(SUM(IsActive = 1), 0) AS ActiveDrivers
            FROM users WHERE Role = 'Driver'")->fetch() ?: [];
        $stats = array_merge($stats, $drivers);
        foreach (['TotalTrips','SuccessTrips','PendingTrips','InProgressTrips','CancelledTrips','TotalDrivers','ActiveDrivers'] as $key) {
            $stats[$key] = (int) ($stats[$key] ?? 0);
        }

        $finance = financial_summary([]);
        $finance['AllTotal'] = (float) ($finance['TotalAmount'] ?? 0) - (float) ($finance['TotalExpense'] ?? 0);
        foreach ($finance as $key => $value) $finance[$key] = (float) $value;

        $alerts = [
            'driverConflicts' => (int) q("SELECT COUNT(*) FROM (
                SELECT DriverID FROM wavedata WHERE Status = 'In Progress' AND DriverID IS NOT NULL
                GROUP BY DriverID HAVING COUNT(*) > 1
            ) conflicts")->fetchColumn(),
            'carConflicts' => (int) q("SELECT COUNT(*) FROM (
                SELECT CarID FROM wavedata WHERE Status = 'In Progress' AND CarID IS NOT NULL
                GROUP BY CarID HAVING COUNT(*) > 1
            ) conflicts")->fetchColumn(),
            'inactiveAssignments' => (int) q("SELECT COUNT(*) FROM wavedata w
                LEFT JOIN users u ON u.ID = w.DriverID
                LEFT JOIN cars c ON c.ID = w.CarID
                WHERE w.Status = 'In Progress' AND
                    (w.DriverID IS NULL OR u.ID IS NULL OR u.IsActive = 0 OR w.CarID IS NULL OR c.ID IS NULL OR c.IsActive = 0)")->fetchColumn(),
            'stalePending' => (int) q("SELECT COUNT(*) FROM wavedata
                WHERE Status = 'Pending' AND CreatedAt < DATE_SUB(NOW(), INTERVAL 24 HOUR)")->fetchColumn(),
        ];

        return ['stats' => $stats, 'finance' => $finance, 'queues' => ['alerts' => $alerts]];
    },
]);
