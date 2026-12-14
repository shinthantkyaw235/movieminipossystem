<?php
declare(strict_types=1);

/*
 * Workflow v2
 *   Admin creates a trip (Pending), then picks car + driver and approves it (In Progress).
 *   Driver only sees assigned trips, records expenses, and marks the trip Success or Cancelled.
 */
const STATUSES = ['Pending', 'In Progress', 'Success', 'Cancelled'];
const PAGE_SIZE = 25;
const DRIVER_EXPENSE_CATEGORIES = [
    'toll' => 'လမ်းကြေး', 'food' => 'စားစရိတ်', 'fuel' => 'ဆီ',
    'repair' => 'ကားပြင်ဆင်စရိတ်', 'labor' => 'အလုပ်သမားခ', 'other' => 'အခြား',
];
const ADMIN_EXPENSE_CATEGORIES = [
    'driver' => 'ယာဉ်မောင်း', 'helper' => 'စပယ်ယာ', 'loading' => 'ကုန်တင်ကုန်ချ',
];

function expense_category_label(string $key): string
{
    return (DRIVER_EXPENSE_CATEGORIES + ADMIN_EXPENSE_CATEGORIES)[$key] ?? $key;
}

function v_category(array $in, string $source): string
{
    $cats = $source === 'Admin' ? ADMIN_EXPENSE_CATEGORIES : DRIVER_EXPENSE_CATEGORIES;
    $v = str_input($in, 'category');
    if (!isset($cats[$v])) throw new AppError('အမျိုးအစား ရွေးချယ်ပါ။');
    return $v;
}

function v_reason(array $in): string
{
    $v = str_input($in, 'reason');
    if (!mb_check_encoding($v, 'UTF-8') || mb_strlen($v) > 150) throw new AppError('အကြောင်းအရင်းသည် အများဆုံး 150 လုံးအထိ ဖြစ်ရပါမည်။');
    return $v;
}

/** Must be called inside a transaction. */
function next_trip_code(): string
{
    $day = date('Y-m-d');
    q('INSERT INTO tripsequence (SeqDate, LastNo) VALUES (?, 1)
       ON DUPLICATE KEY UPDATE LastNo = LastNo + 1', [$day]);
    $n = (int) q('SELECT LastNo FROM tripsequence WHERE SeqDate = ?', [$day])->fetchColumn();
    return sprintf('TRIP-%s-%04d', str_replace('-', '', $day), $n);
}

/** Location, pickup/delivery places, phone, date, free-text time, description and amount. */
function trip_fields(array $in): array
{
    $location = str_input($in, 'location');
    if (!in_array($location, ['မြို့တွင်း', 'နယ်ဝေး'], true)) {
        throw new AppError('ခရီးစဉ်အမျိုးအစားကို မြို့တွင်း သို့မဟုတ် နယ်ဝေး ရွေးချယ်ပါ။');
    }
    $desc = str_input($in, 'description');
    if (mb_strlen($desc) > 255) throw new AppError('အကြောင်းအရာသည် အများဆုံး 255 လုံးအထိ ဖြစ်ရပါမည်။');
    return [
        'Location'    => $location,
        'Start'       => v_text($in, 'start', 'ပို့ဆောင်ရမည့်နေရာ', 100),
        'End'         => v_text($in, 'end', 'သယ်ယူရမည့်နေရာ', 100),
        'PhoneNumber' => v_text($in, 'phone_number', 'ဖုန်းနံပါတ်', 30),
        'StartDate'   => v_date($in, 'start_date', 'ခရီးစဉ်'),
        'StartTime'   => v_text($in, 'start_time', 'အချိန်', 50),
        'Description' => $desc !== '' ? $desc : null,
        'Amount'      => v_amount($in, 'amount', 'ပမာဏ'),
    ];
}

/** Locks the trip row for the rest of the transaction. $driverId restricts to the assigned driver. */
function lock_trip(int $tripId, ?int $driverId = null): array
{
    $sql = 'SELECT * FROM wavedata WHERE ID = ?';
    $params = [$tripId];
    if ($driverId !== null) { $sql .= ' AND DriverID = ?'; $params[] = $driverId; }
    $trip = q($sql . ' FOR UPDATE', $params)->fetch();
    if (!$trip) throw new AppError('ခရီးစဉ် မတွေ့ပါ။', 404);
    return $trip;
}

/** What a driver may see of a trip: no price, no net, no admin-side expenses. */
function driver_trip_view(array $t): array
{
    $mine = (float) ($t['DriverExpense'] ?? 0);
    foreach (['Amount', 'Total', 'TotalExpense', 'AdminExpense', 'DriverExpense', 'CreatedAt', 'AssignedAt'] as $k) unset($t[$k]);
    $t['MyExpense'] = $mine;
    return $t;
}

/** Driver view: current assignments plus read-only history from prior assignments; only own expenses are exposed. */
function get_trip(int $tripId, ?int $driverId = null): array
{
    $sql = 'SELECT t.*, w.PhoneNumber, w.StartTime FROM wavesummary t JOIN wavedata w ON w.ID = t.TripID WHERE t.TripID = ?';
    $params = [$tripId];
    if ($driverId !== null) { $sql .= ' AND (t.DriverID = ? OR EXISTS (SELECT 1 FROM trip_assignment_history ah WHERE ah.TripID = ? AND ah.OldDriverID = ?))'; $params[] = $driverId; $params[] = $tripId; $params[] = $driverId; }
    $trip = q($sql, $params)->fetch();
    if (!$trip) throw new AppError('ခရီးစဉ် မတွေ့ပါ။', 404);
    if ($driverId !== null) {
        $trip['IsCurrentDriver'] = (int) $trip['DriverID'] === (int) $driverId ? 1 : 0;
        $trip['DriverExpense'] = (float) q("SELECT COALESCE(SUM(MinusAmount),0) FROM cost WHERE WaveID = ? AND CreatedByID = ? AND Source = 'Driver'", [$tripId, $driverId])->fetchColumn();
    }
    $trip['expenses'] = q('SELECT c.ID, c.Category, c.Source, c.Title, c.MinusAmount, c.CreatedAt, c.CreatedByID, u.DriverName AS CreatedBy
                           FROM cost c JOIN users u ON u.ID = c.CreatedByID
                           WHERE c.WaveID = ?' . ($driverId !== null ? " AND c.Source = 'Driver' AND c.CreatedByID = ?" : '') . '
                           ORDER BY c.ID DESC', $driverId !== null ? [$tripId, $driverId] : [$tripId])->fetchAll();
    if ($driverId === null) {
        $trip['assignment_history'] = q('SELECT h.*, od.DriverName AS OldDriverName, nd.DriverName AS NewDriverName, oc.CarNumber AS OldCarNumber, nc.CarNumber AS NewCarNumber, u.DriverName AS ChangedBy FROM trip_assignment_history h LEFT JOIN users od ON od.ID=h.OldDriverID LEFT JOIN users nd ON nd.ID=h.NewDriverID LEFT JOIN cars oc ON oc.ID=h.OldCarID LEFT JOIN cars nc ON nc.ID=h.NewCarID LEFT JOIN users u ON u.ID=h.ChangedByID WHERE h.TripID=? ORDER BY h.ID DESC', [$tripId])->fetchAll();
    }
    return $driverId !== null ? driver_trip_view($trip) + ['expenses' => $trip['expenses']] : $trip;
}

/* ---------- Driver actions: expenses and finishing only ---------- */

function driver_add_expense(array $driver, array $in): void
{
    $tripId = v_id($in, 'trip_id');
    $cat    = v_category($in, 'Driver');
    $reason = v_reason($in);
    $amount = v_amount($in, 'amount', 'ပမာဏ');
    $key    = request_key($in);
    transaction(function () use ($driver, $tripId, $cat, $reason, $amount, $key) {
        $trip = lock_trip($tripId, (int) $driver['ID']);
        if ($key !== null && q('SELECT ID FROM cost WHERE CreatedByID = ? AND RequestKey = ?', [$driver['ID'], $key])->fetch()) return;
        if ($trip['Status'] !== 'In Progress') throw new AppError('ခရီးစဉ် ဆောင်ရွက်နေစဉ်တွင်သာ ကုန်ကျစရိတ် ထည့်နိုင်ပါသည်။', 409);
        q("INSERT INTO cost (WaveID, CreatedByID, Category, Source, Title, MinusAmount, RequestKey, ApprovalStatus)
           VALUES (?,?,?,'Driver',?,?,?,'Approved')", [$tripId, $driver['ID'], $cat, $reason, $amount, $key]);
        audit((int) $driver['ID'], 'Driver Add Expense', 'cost', (int) db()->lastInsertId(), null, ['WaveID' => $tripId, 'Category' => $cat, 'Title' => $reason, 'MinusAmount' => $amount]);
    });
}

function driver_update_expense(array $driver, array $in): void
{
    $id     = v_id($in);
    $cat    = v_category($in, 'Driver');
    $reason = v_reason($in);
    $amount = v_amount($in, 'amount', 'ပမာဏ');
    transaction(function () use ($driver, $id, $cat, $reason, $amount) {
        $e = q("SELECT ID, WaveID, CreatedByID, Category, Title, MinusAmount FROM cost WHERE ID = ? AND Source = 'Driver' AND CreatedByID = ? FOR UPDATE", [$id, $driver['ID']])->fetch();
        if (!$e) throw new AppError('ကုန်ကျစရိတ် မှတ်တမ်း မတွေ့ပါ။', 404);
        $trip = lock_trip((int) $e['WaveID'], (int) $driver['ID']);
        if ($trip['Status'] !== 'In Progress') throw new AppError('ခရီးစဉ် ပြီးဆုံးပြီး သို့မဟုတ် ပယ်ဖျက်ပြီးပါက ပြင်ဆင်၍ မရပါ။', 409);
        q('UPDATE cost SET Category = ?, Title = ?, MinusAmount = ? WHERE ID = ?', [$cat, $reason, $amount, $id]);
        audit((int) $driver['ID'], 'Driver Edit Expense', 'cost', $id, $e, ['Category' => $cat, 'Title' => $reason, 'MinusAmount' => $amount]);
    });
}

function driver_delete_expense(array $driver, array $in): void
{
    $id = v_id($in);
    transaction(function () use ($driver, $id) {
        $e = q("SELECT ID, WaveID, CreatedByID, Category, Title, MinusAmount FROM cost WHERE ID = ? AND Source = 'Driver' AND CreatedByID = ? FOR UPDATE", [$id, $driver['ID']])->fetch();
        if (!$e) throw new AppError('ကုန်ကျစရိတ် မှတ်တမ်း မတွေ့ပါ။', 404);
        $trip = lock_trip((int) $e['WaveID'], (int) $driver['ID']);
        if ($trip['Status'] !== 'In Progress') throw new AppError('ခရီးစဉ် ပြီးဆုံးပြီး သို့မဟုတ် ပယ်ဖျက်ပြီးပါက ဖျက်၍ မရပါ။', 409);
        q('DELETE FROM cost WHERE ID = ?', [$id]);
        audit((int) $driver['ID'], 'Driver Delete Expense', 'cost', $id, $e, null);
    });
}

/** Driver marks an assigned (In Progress) trip Success or Cancelled, exactly once. */
function driver_finish_trip(array $driver, array $in, string $newStatus): void
{
    $tripId = v_id($in, 'trip_id');
    $reason = null;
    if ($newStatus === 'Cancelled') {
        $note = mb_substr(str_input($in, 'note'), 0, 200);
        $reason = $note !== '' ? $note : null;
    }
    transaction(function () use ($driver, $tripId, $reason, $newStatus) {
        $trip = lock_trip($tripId, (int) $driver['ID']);
        if ($trip['Status'] !== 'In Progress') throw new AppError('ဆောင်ရွက်နေသော ခရီးစဉ်ကိုသာ ပြီးဆုံး သို့မဟုတ် ပယ်ဖျက်နိုင်ပါသည်။', 409);
        $end = max(date('Y-m-d'), (string) $trip['StartDate']);
        $st = q("UPDATE wavedata SET Status = ?, EndDate = ?, CancelReason = ? WHERE ID = ? AND DriverID = ? AND Status = 'In Progress'",
            [$newStatus, $end, $reason, $tripId, $driver['ID']]);
        if ($st->rowCount() !== 1) throw new AppError('ဤခရီးစဉ်ကို အပြီးသတ်ပြီးဖြစ်ပါသည်။', 409);
        audit((int) $driver['ID'], $newStatus === 'Success' ? 'Driver Complete Trip' : 'Driver Cancel Trip', 'wavedata', $tripId,
            ['Status' => 'In Progress'], ['Status' => $newStatus, 'EndDate' => $end, 'CancelReason' => $reason]);
    });
}

/* ---------- Listing ---------- */

/** Builds a WHERE clause over wavesummary. $driverId, when given, overrides any driver filter. */
function trip_filter(array $in, ?int $driverId = null): array
{
    $w = ['1=1'];
    $p = [];
    if ($driverId !== null) { $w[] = '(t.DriverID = ? OR EXISTS (SELECT 1 FROM trip_assignment_history ah WHERE ah.TripID = t.TripID AND ah.OldDriverID = ?))'; $p[] = $driverId; $p[] = $driverId; }
    elseif (ctype_digit(str_input($in, 'driver_id'))) { $w[] = 't.DriverID = ?'; $p[] = (int) str_input($in, 'driver_id'); }
    if (($v = str_input($in, 'code')) !== '') { $w[] = "t.TripCode LIKE ? ESCAPE '!'"; $p[] = like($v); }
    if (($v = str_input($in, 'car')) !== '')  { $w[] = "t.CarNumber LIKE ? ESCAPE '!'"; $p[] = like($v); }
    if (valid_date($v = str_input($in, 'from'))) { $w[] = 't.StartDate >= ?'; $p[] = $v; }
    if (valid_date($v = str_input($in, 'to')))   { $w[] = 't.StartDate <= ?'; $p[] = $v; }
    $status = str_input($in, 'status');
    if (in_array($status, STATUSES, true)) { $w[] = 't.Status = ?'; $p[] = $status; }
    elseif ($status === 'History') { $w[] = "t.Status IN ('Success','Cancelled')"; }
    return [implode(' AND ', $w), $p];
}

function paginate(string $select, string $from, string $where, array $params, string $order, array $in): array
{
    $total = (int) q("SELECT COUNT(*) FROM $from WHERE $where", $params)->fetchColumn();
    $pages = max(1, (int) ceil($total / PAGE_SIZE));
    $page  = min($pages, max(1, (int) str_input($in, 'page')));
    $rows  = q("SELECT $select FROM $from WHERE $where ORDER BY $order LIMIT " . PAGE_SIZE . ' OFFSET ' . (($page - 1) * PAGE_SIZE), $params)->fetchAll();
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function list_trips(array $in, ?int $driverId = null): array
{
    [$where, $p] = trip_filter($in, $driverId);
    $res = paginate('t.*, w.PhoneNumber, w.StartTime', 'wavesummary t JOIN wavedata w ON w.ID = t.TripID', $where, $p, 't.CreatedAt DESC, t.TripID DESC', $in);
    if ($driverId !== null) {
        foreach ($res['rows'] as &$row) {
            $row['IsCurrentDriver'] = (int) $row['DriverID'] === (int) $driverId ? 1 : 0;
            $row['DriverExpense'] = (float) q("SELECT COALESCE(SUM(MinusAmount),0) FROM cost WHERE WaveID = ? AND CreatedByID = ? AND Source = 'Driver'", [$row['TripID'], $driverId])->fetchColumn();
            $row = driver_trip_view($row);
        }
        unset($row);
    }
    return $res;
}

function status_counts(?int $driverId = null): array
{
    $rows = $driverId === null
        ? q('SELECT Status, COUNT(*) AS n FROM wavedata GROUP BY Status')->fetchAll()
        : q('SELECT Status, COUNT(*) AS n FROM wavedata WHERE DriverID = ? GROUP BY Status', [$driverId])->fetchAll();
    $c = array_fill_keys(STATUSES, 0);
    foreach ($rows as $r) $c[$r['Status']] = (int) $r['n'];
    return ['TotalTrips' => array_sum($c), 'PendingTrips' => $c['Pending'], 'InProgressTrips' => $c['In Progress'],
            'SuccessTrips' => $c['Success'], 'CancelledTrips' => $c['Cancelled']];
}
