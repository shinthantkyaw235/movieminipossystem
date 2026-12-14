<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
api('Driver', ['GET' => fn(array $in, array $u) => [
    'stats'  => status_counts($u['ID']),
    'active' => array_map('driver_trip_view', q("SELECT w.*, (SELECT COALESCE(SUM(c.MinusAmount),0) FROM cost c WHERE c.WaveID=w.TripID AND c.CreatedByID=? AND c.Source='Driver') AS DriverExpense, 1 AS IsCurrentDriver FROM wavesummary w WHERE w.DriverID = ? AND w.Status = 'In Progress' ORDER BY w.StartDate, w.TripID", [$u['ID'], $u['ID']])->fetchAll()),
]]);
