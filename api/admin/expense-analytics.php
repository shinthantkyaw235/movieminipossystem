<?php
declare(strict_types=1);
require __DIR__ . '/../../includes/api.php';
require ROOT_PATH . '/includes/admin.php';

/** Expense analytics use the expense entry timestamp (cost.CreatedAt), not trip start date. */
function expense_analytics_period(string $period): array
{
    $today = new DateTimeImmutable('today');
    $start = null;
    switch ($period) {
        case 'day':
            $start = $today;
            break;
        case 'week':
            $start = $today->modify('-' . ((int) $today->format('N') - 1) . ' days');
            break;
        case 'month':
            $start = $today->modify('first day of this month');
            break;
        case 'halfyear':
            $start = $today->modify('first day of this month')->modify('-5 months');
            break;
        case 'year':
            $start = $today->setDate((int) $today->format('Y'), 1, 1);
            break;
        case 'all':
            return [null, null];
        default:
            throw new AppError('ကာလရွေးချယ်မှု မမှန်ကန်ပါ။');
    }
    return [$start->format('Y-m-d 00:00:00'), $today->modify('+1 day')->format('Y-m-d 00:00:00')];
}

function expense_analytics_date_filter(string $alias, ?string $from, ?string $until): array
{
    if ($from === null || $until === null) return ['', []];
    return [" AND $alias.CreatedAt >= ? AND $alias.CreatedAt < ?", [$from, $until]];
}

api('Admin', ['GET' => function (array $in): array {
    $view = str_input($in, 'view');
    $period = str_input($in, 'period') ?: 'day';
    [$from, $until] = expense_analytics_period($period);
    [$dateSql, $dateParams] = expense_analytics_date_filter('c', $from, $until);

    if ($view === 'summary') {
        $rows = q("SELECT c.Source, c.Category, COUNT(*) AS ExpenseCount,
                          COALESCE(SUM(c.MinusAmount),0) AS Total
                   FROM cost c WHERE 1=1 $dateSql
                   GROUP BY c.Source, c.Category
                   ORDER BY c.Source, c.Category", $dateParams)->fetchAll();
        $sourceTotals = ['Driver' => 0.0, 'Admin' => 0.0];
        $grand = 0.0;
        foreach ($rows as &$row) {
            $row['ExpenseCount'] = (int) $row['ExpenseCount'];
            $row['Total'] = (float) $row['Total'];
            $sourceTotals[$row['Source']] = ($sourceTotals[$row['Source']] ?? 0) + $row['Total'];
            $grand += $row['Total'];
        }
        unset($row);
        return [
            'period' => $period,
            'from' => $from ? substr($from, 0, 10) : null,
            'to' => $until ? date('Y-m-d', strtotime($until . ' -1 day')) : null,
            'rows' => $rows,
            'source_totals' => $sourceTotals,
            'grand_total' => $grand,
        ];
    }

    if ($view === 'car-repair') {
        $cars = q('SELECT ID, CarNumber, CarType, IsActive FROM cars ORDER BY IsActive DESC, CarNumber')->fetchAll();
        $carIdRaw = str_input($in, 'car_id');
        if ($carIdRaw === '') {
            return ['period' => $period, 'cars' => $cars, 'selected_car' => null, 'total' => 0, 'expense_count' => 0, 'trip_count' => 0, 'trips' => []];
        }
        if (!ctype_digit($carIdRaw) || (int) $carIdRaw < 1) throw new AppError('ကားရွေးချယ်မှု မမှန်ကန်ပါ။');
        $carId = (int) $carIdRaw;
        $car = q('SELECT ID, CarNumber, CarType, IsActive FROM cars WHERE ID = ?', [$carId])->fetch();
        if (!$car) throw new AppError('ရွေးချယ်ထားသောကားကို မတွေ့ပါ။', 404);

        $carJoin = 'JOIN cars selected_car ON selected_car.ID = ? AND (w.CarID = selected_car.ID OR (w.CarID IS NULL AND w.CarNumber = selected_car.CarNumber))';
        $baseParams = [$carId, ...$dateParams];
        $summary = q("SELECT COUNT(*) AS ExpenseCount, COALESCE(SUM(c.MinusAmount),0) AS Total,
                             COUNT(DISTINCT w.ID) AS TripCount
                      FROM cost c JOIN wavedata w ON w.ID = c.WaveID $carJoin
                      WHERE c.Category = 'repair' $dateSql", $baseParams)->fetch();
        $trips = q("SELECT w.ID AS TripID, w.TripCode, w.StartDate, w.Start, w.End,
                           w.DriverName, COUNT(c.ID) AS ExpenseCount,
                           COALESCE(SUM(c.MinusAmount),0) AS RepairExpense,
                           MAX(c.CreatedAt) AS LastExpenseAt
                    FROM cost c JOIN wavedata w ON w.ID = c.WaveID $carJoin
                    WHERE c.Category = 'repair' $dateSql
                    GROUP BY w.ID, w.TripCode, w.StartDate, w.Start, w.End, w.DriverName
                    ORDER BY LastExpenseAt DESC, w.ID DESC", $baseParams)->fetchAll();
        foreach ($trips as &$trip) {
            $trip['TripID'] = (int) $trip['TripID'];
            $trip['ExpenseCount'] = (int) $trip['ExpenseCount'];
            $trip['RepairExpense'] = (float) $trip['RepairExpense'];
        }
        unset($trip);
        return [
            'period' => $period,
            'cars' => $cars,
            'selected_car' => $car,
            'total' => (float) $summary['Total'],
            'expense_count' => (int) $summary['ExpenseCount'],
            'trip_count' => (int) $summary['TripCount'],
            'trips' => $trips,
        ];
    }

    if ($view === 'labor') {
        $labels = ['driver' => 'ယာဉ်မောင်း', 'helper' => 'စပယ်ယာ', 'loading' => 'ကုန်တင်ကုန်ချ'];
        $rows = q("SELECT c.Category, COUNT(*) AS ExpenseCount, COALESCE(SUM(c.MinusAmount),0) AS Total
                   FROM cost c
                   WHERE c.Source = 'Admin' AND c.Category IN ('driver','helper','loading') $dateSql
                   GROUP BY c.Category", $dateParams)->fetchAll();
        $totals = [];
        foreach ($labels as $key => $label) $totals[$key] = ['label' => $label, 'expense_count' => 0, 'total' => 0.0];
        foreach ($rows as $row) {
            $key = (string) $row['Category'];
            if (isset($totals[$key])) {
                $totals[$key]['expense_count'] = (int) $row['ExpenseCount'];
                $totals[$key]['total'] = (float) $row['Total'];
            }
        }
        $grand = array_sum(array_column($totals, 'total'));
        return [
            'period' => $period,
            'from' => $from ? substr($from, 0, 10) : null,
            'to' => $until ? date('Y-m-d', strtotime($until . ' -1 day')) : null,
            'categories' => $totals,
            'grand_total' => $grand,
        ];
    }

    throw new AppError('စာရင်းအမျိုးအစား မမှန်ကန်ပါ။');
}]);
