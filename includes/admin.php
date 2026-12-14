<?php
declare(strict_types=1);

/* Admin-only operations. Every change is written to auditlog in the same transaction. */

function find_driver(int $id): array
{
    $d = q("SELECT ID, DriverName, Username, IsActive FROM users WHERE ID = ? AND Role = 'Driver' FOR UPDATE", [$id])->fetch();
    if (!$d) throw new AppError('ယာဉ်မောင်း မတွေ့ပါ။', 404);
    return $d;
}

function admin_create_driver(array $admin, array $in): void
{
    $name = v_text($in, 'driver_name', 'ယာဉ်မောင်းအမည်', 100);
    $username = v_username($in);
    $password = v_password($in);
    transaction(function () use ($admin, $name, $username, $password) {
        $id = insert_user($name, $username, $password, 'Driver');
        audit($admin['ID'], 'Create Driver', 'users', $id, null, ['DriverName' => $name, 'Username' => $username]);
    });
}

function admin_update_driver(array $admin, array $in): void
{
    $id = v_id($in);
    $new = ['DriverName' => v_text($in, 'driver_name', 'ယာဉ်မောင်းအမည်', 100), 'Username' => v_username($in)];
    transaction(function () use ($admin, $id, $new) {
        $old = find_driver($id);
        if (q('SELECT ID FROM users WHERE Username = ? AND ID <> ?', [$new['Username'], $id])->fetch()) {
            throw new AppError('ဤအသုံးပြုသူအမည်ကို အသုံးပြုပြီးဖြစ်ပါသည်။', 409);
        }
        // Existing trips keep their DriverName snapshot
        q('UPDATE users SET DriverName = ?, Username = ? WHERE ID = ?', [$new['DriverName'], $new['Username'], $id]);
        audit($admin['ID'], 'Edit Driver', 'users', $id, $old, $new);
    });
}

function admin_reset_password(array $admin, array $in): void
{
    $id = v_id($in);
    $password = v_password($in);
    transaction(function () use ($admin, $id, $password) {
        find_driver($id);
        q('UPDATE users SET PasswordHash = ? WHERE ID = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
        revoke_sessions($id);
        audit($admin['ID'], 'Reset Password', 'users', $id);
    });
}

function admin_set_active(array $admin, array $in): void
{
    $id = v_id($in);
    $active = str_input($in, 'active') === '1' ? 1 : 0;
    transaction(function () use ($admin, $id, $active) {
        $old = find_driver($id);
        if ($active === 0 && q("SELECT ID FROM wavedata WHERE DriverID = ? AND Status = 'In Progress' LIMIT 1", [$id])->fetch()) {
            throw new AppError('ဤယာဉ်မောင်းတွင် လက်ရှိဆောင်ရွက်နေသော ခရီးစဉ်ရှိနေပါသည်။ ခရီးစဉ်ကို အခြားယာဉ်မောင်းထံ လွှဲပြောင်းပြီးမှ အကောင့်ပိတ်ပါ။', 409);
        }
        q('UPDATE users SET IsActive = ? WHERE ID = ?', [$active, $id]);
        if ($active === 0) revoke_sessions($id);
        audit($admin['ID'], $active ? 'Activate Account' : 'Deactivate Account', 'users', $id,
            ['IsActive' => (int) $old['IsActive']], ['IsActive' => $active]);
    });
}

/* ---------- Cars ---------- */

function v_car_number(array $in): string
{
    return strtoupper(v_text($in, 'car_number', 'ကားနံပါတ်', 30));
}

function v_car_type(array $in): string
{
    $v = str_input($in, 'car_type');
    if (!mb_check_encoding($v, 'UTF-8') || mb_strlen($v) > 60) throw new AppError('ကားအမျိုးအစားသည် အများဆုံး 60 လုံးအထိ ဖြစ်ရပါမည်။');
    return $v;
}

function find_car(int $id): array
{
    $c = q('SELECT ID, CarNumber, CarType, IsActive FROM cars WHERE ID = ? FOR UPDATE', [$id])->fetch();
    if (!$c) throw new AppError('ကား မတွေ့ပါ။', 404);
    return $c;
}

function admin_create_car(array $admin, array $in): void
{
    $number = v_car_number($in);
    $type = v_car_type($in);
    transaction(function () use ($admin, $number, $type) {
        if (q('SELECT ID FROM cars WHERE CarNumber = ?', [$number])->fetch()) throw new AppError('ဤကားနံပါတ်ကို မှတ်ပုံတင်ပြီးဖြစ်ပါသည်။', 409);
        q('INSERT INTO cars (CarNumber, CarType) VALUES (?,?)', [$number, $type]);
        audit($admin['ID'], 'Create Car', 'cars', (int) db()->lastInsertId(), null, ['CarNumber' => $number, 'CarType' => $type]);
    });
}

function admin_update_car(array $admin, array $in): void
{
    $id = v_id($in);
    $new = ['CarNumber' => v_car_number($in), 'CarType' => v_car_type($in)];
    transaction(function () use ($admin, $id, $new) {
        $old = find_car($id);
        if (q("SELECT ID FROM wavedata WHERE CarID = ? AND Status = 'In Progress' LIMIT 1", [$id])->fetch()) {
            throw new AppError('ဤကားတွင် လက်ရှိဆောင်ရွက်နေသော ခရီးစဉ်ရှိနေပါသည်။ ခရီးစဉ်ပြီးဆုံး/ပြောင်းလဲပြီးမှ ကားအချက်အလက်ကို ပြင်ပါ။', 409);
        }
        if (q('SELECT ID FROM cars WHERE CarNumber = ? AND ID <> ?', [$new['CarNumber'], $id])->fetch()) throw new AppError('ဤကားနံပါတ်ကို မှတ်ပုံတင်ပြီးဖြစ်ပါသည်။', 409);
        q('UPDATE cars SET CarNumber = ?, CarType = ? WHERE ID = ?', [$new['CarNumber'], $new['CarType'], $id]);
        // Trips that are still running show the corrected number; finished trips keep their snapshot
        q("UPDATE wavedata SET CarNumber = ?, CarType = ? WHERE CarID = ? AND Status IN ('Pending','In Progress')", [$new['CarNumber'], $new['CarType'], $id]);
        audit($admin['ID'], 'Edit Car', 'cars', $id, $old, $new);
    });
}

function admin_set_car_active(array $admin, array $in): void
{
    $id = v_id($in);
    $active = str_input($in, 'active') === '1' ? 1 : 0;
    transaction(function () use ($admin, $id, $active) {
        $old = find_car($id);
        if ($active === 0 && q("SELECT ID FROM wavedata WHERE CarID = ? AND Status = 'In Progress' LIMIT 1", [$id])->fetch()) {
            throw new AppError('ဤကားတွင် လက်ရှိဆောင်ရွက်နေသော ခရီးစဉ်ရှိနေပါသည်။ ခရီးစဉ်ပြီးဆုံး/ပြောင်းလဲပြီးမှ ကားပိတ်ပါ။', 409);
        }
        q('UPDATE cars SET IsActive = ? WHERE ID = ?', [$active, $id]);
        audit($admin['ID'], $active ? 'Activate Car' : 'Deactivate Car', 'cars', $id, ['IsActive' => (int) $old['IsActive']], ['IsActive' => $active]);
    });
}

/* ---------- Trips: Admin does everything ---------- */

function admin_create_trip(array $admin, array $in): int
{
    $f = trip_fields($in);
    $key = request_key($in);
    $existing = fn() => $key === null ? false
        : q('SELECT ID FROM wavedata WHERE CreatedByID = ? AND RequestKey = ?', [$admin['ID'], $key])->fetchColumn();
    if ($id = $existing()) return (int) $id;
    try {
        return transaction(function () use ($admin, $f, $key) {
            q("INSERT INTO wavedata (TripCode, Location, StartDate, PhoneNumber, StartTime, `Start`, `End`, Description, Amount, Status, CreatedByID, RequestKey)
               VALUES (?,?,?,?,?,?,?,?,?,'Pending',?,?)",
                [next_trip_code(), $f['Location'], $f['StartDate'], $f['PhoneNumber'], $f['StartTime'], $f['Start'], $f['End'], $f['Description'], $f['Amount'], $admin['ID'], $key]);
            $id = (int) db()->lastInsertId();
            audit($admin['ID'], 'Create Trip', 'wavedata', $id, null, $f);
            return $id;
        });
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000' && ($id = $existing())) return (int) $id;
        throw $ex;
    }
}

/** Corrects trip details (any status). TripCode, driver, car and status are changed by other actions. */
function admin_update_trip(array $admin, array $in): void
{
    $id = v_id($in);
    $f = trip_fields($in);
    transaction(function () use ($admin, $id, $f, $in) {
        $old = lock_trip($id);
        $set = $f;
        if (in_array($old['Status'], ['Success', 'Cancelled'], true)) {
            $set['EndDate'] = v_date($in, 'end_date', 'ပြီးဆုံးရက်');
            if ($set['EndDate'] < $f['StartDate']) throw new AppError('ပြီးဆုံးရက်သည် စတင်ရက်ထက် စော၍ မရပါ။');
            if ($old['Status'] === 'Cancelled') {
                $note = mb_substr(str_input($in, 'cancel_reason'), 0, 255);
                $set['CancelReason'] = $note !== '' ? $note : null;
            }
        }
        $cols = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($set)));
        q("UPDATE wavedata SET $cols WHERE ID = ?", [...array_values($set), $id]);
        audit($admin['ID'], 'Edit Trip', 'wavedata', $id, array_intersect_key($old, $set), $set);
    });
}

/** Assigns once. Reassignment is a deliberate, reasoned admin action with conflict checks. */
function admin_assign_trip(array $admin, array $in): void
{
    $id = v_id($in);
    $carId = v_id($in, 'car_id');
    $driverId = v_id($in, 'driver_id');
    $reason = mb_substr(str_input($in, 'assignment_reason'), 0, 255);
    $confirmed = str_input($in, 'confirm_reassign') === '1';
    transaction(function () use ($admin, $id, $carId, $driverId, $reason, $confirmed) {
        $old = lock_trip($id);
        if (!in_array($old['Status'], ['Pending', 'In Progress'], true)) {
            throw new AppError('ပြီးဆုံး/ပယ်ဖျက်ထားသော ခရီးစဉ်ကို ပြန်ဖွင့်ပြီးမှ ကား/ယာဉ်မောင်း သတ်မှတ်ပါ။', 409);
        }
        // Lock the resources so simultaneous assignments cannot reserve the same car/driver.
        $car = q('SELECT ID, CarNumber, CarType, IsActive FROM cars WHERE ID = ? FOR UPDATE', [$carId])->fetch();
        if (!$car || (int) $car['IsActive'] !== 1) throw new AppError('ရွေးချယ်ထားသော ကားကို အသုံးပြု၍ မရပါ။', 422);
        $driver = q("SELECT ID, DriverName, IsActive FROM users WHERE ID = ? AND Role = 'Driver' FOR UPDATE", [$driverId])->fetch();
        if (!$driver || (int) $driver['IsActive'] !== 1) throw new AppError('ရွေးချယ်ထားသော ယာဉ်မောင်းကို အသုံးပြု၍ မရပါ။', 422);
        $changed = $old['Status'] === 'In Progress' && ((int)$old['CarID'] !== $carId || (int)$old['DriverID'] !== $driverId);
        if ($changed && (!$confirmed || mb_strlen(trim($reason)) < 5)) {
            throw new AppError('ကား/ယာဉ်မောင်း ပြောင်းရန် အတည်ပြုချက်နှင့် အကြောင်းပြချက် (အနည်းဆုံး ၅ လုံး) လိုအပ်ပါသည်။', 422);
        }
        if ($old['Status'] === 'In Progress' && !$changed) throw new AppError('ကားနှင့် ယာဉ်မောင်းသည် ရွေးချယ်ပြီးသား ဖြစ်ပါသည်။ ပြောင်းလဲစရာမရှိပါ။', 409);
        $conflict = q("SELECT TripCode FROM wavedata WHERE ID <> ? AND Status = 'In Progress' AND (DriverID = ? OR CarID = ?) LIMIT 1 FOR UPDATE", [$id, $driverId, $carId])->fetch();
        if ($conflict) throw new AppError('ရွေးချယ်ထားသော ကား သို့မဟုတ် ယာဉ်မောင်းသည် အခြားဆောင်ရွက်နေသော ခရီးစဉ် (' . $conflict['TripCode'] . ') တွင် အသုံးပြုနေပါသည်။', 409);
        q("UPDATE wavedata SET DriverID = ?, DriverName = ?, CarID = ?, CarNumber = ?, CarType = ?, Status = 'In Progress', AssignedAt = COALESCE(AssignedAt, NOW()) WHERE ID = ?",
            [$driver['ID'], $driver['DriverName'], $car['ID'], $car['CarNumber'], $car['CarType'], $id]);
        q('INSERT INTO trip_assignment_history (TripID, OldDriverID, NewDriverID, OldCarID, NewCarID, Action, Reason, ChangedByID) VALUES (?,?,?,?,?,?,?,?)',
            [$id, $old['DriverID'], $driver['ID'], $old['CarID'], $car['ID'], $changed ? 'Reassign' : 'Assign', $changed ? $reason : null, $admin['ID']]);
        audit($admin['ID'], $changed ? 'Reassign Trip' : 'Assign Trip', 'wavedata', $id,
            ['Status' => $old['Status'], 'DriverID' => $old['DriverID'], 'CarID' => $old['CarID'], 'CarNumber' => $old['CarNumber']],
            ['Status' => 'In Progress', 'DriverID' => (int)$driver['ID'], 'CarID' => (int)$car['ID'], 'CarNumber' => $car['CarNumber'], 'Reason' => $reason ?: null]);
    });
}

/** Takes the car and driver back off a trip (In Progress -> Pending) without recreating the trip. */
function admin_unassign_trip(array $admin, array $in): void
{
    $id = v_id($in);
    $reason = mb_substr(str_input($in, 'assignment_reason'), 0, 255);
    if (str_input($in, 'confirm_reassign') !== '1' || mb_strlen(trim($reason)) < 5) throw new AppError('သတ်မှတ်ချက် ပယ်ဖျက်ရန် အတည်ပြုချက်နှင့် အကြောင်းပြချက် လိုအပ်ပါသည်။');
    transaction(function () use ($admin, $id, $reason) {
        $old = lock_trip($id);
        if ($old['Status'] !== 'In Progress') throw new AppError('ကား/ယာဉ်မောင်း သတ်မှတ်ပြီး ခရီးစဉ်တွင်သာ ပယ်ဖျက်နိုင်ပါသည်။', 409);
        q("UPDATE wavedata SET DriverID = NULL, DriverName = NULL, CarID = NULL, CarNumber = NULL, CarType = NULL, AssignedAt = NULL, Status = 'Pending' WHERE ID = ?", [$id]);
        q("INSERT INTO trip_assignment_history (TripID, OldDriverID, NewDriverID, OldCarID, NewCarID, Action, Reason, ChangedByID) VALUES (?,?,NULL,?,NULL,'Unassign',?,?)", [$id, $old['DriverID'], $old['CarID'], $reason, $admin['ID']]);
        audit($admin['ID'], 'Unassign Trip', 'wavedata', $id,
            ['Status' => 'In Progress', 'DriverID' => $old['DriverID'], 'CarNumber' => $old['CarNumber']], ['Status' => 'Pending']);
    });
}

function admin_finish_trip(array $admin, array $in, string $newStatus): void
{
    $id = v_id($in);
    $note = mb_substr(str_input($in, 'note'), 0, 200);
    transaction(function () use ($admin, $id, $note, $newStatus) {
        $old = lock_trip($id);
        if ($newStatus === 'Success' && $old['Status'] !== 'In Progress') {
            throw new AppError('ကား/ယာဉ်မောင်း သတ်မှတ်ပြီး ခရီးစဉ်ကိုသာ ပြီးဆုံးကြောင်း မှတ်နိုင်ပါသည်။', 409);
        }
        if ($newStatus === 'Cancelled' && !in_array($old['Status'], ['Pending', 'In Progress'], true)) {
            throw new AppError('ဤခရီးစဉ်ကို ပယ်ဖျက်၍ မရပါ။', 409);
        }
        $end = max(date('Y-m-d'), (string) $old['StartDate']);
        $reason = $newStatus === 'Cancelled' && $note !== '' ? $note : null;
        q('UPDATE wavedata SET Status = ?, EndDate = ?, CancelReason = ? WHERE ID = ?', [$newStatus, $end, $reason, $id]);
        audit($admin['ID'], $newStatus === 'Success' ? 'Complete Trip' : 'Cancel Trip', 'wavedata', $id,
            ['Status' => $old['Status']], ['Status' => $newStatus, 'EndDate' => $end, 'CancelReason' => $reason]);
    });
}

/** Success/Cancelled -> In Progress (or Pending when no driver was ever assigned). */
function admin_reopen_trip(array $admin, array $in): void
{
    $id = v_id($in);
    transaction(function () use ($admin, $id) {
        $old = lock_trip($id);
        if (!in_array($old['Status'], ['Success', 'Cancelled'], true)) throw new AppError('ပြီးဆုံးပြီး သို့မဟုတ် ပယ်ဖျက်ပြီး ခရီးစဉ်ကိုသာ ပြန်ဖွင့်နိုင်ပါသည်။', 409);
        $new = $old['DriverID'] !== null ? 'In Progress' : 'Pending';
        q('UPDATE wavedata SET Status = ?, EndDate = NULL, CancelReason = NULL WHERE ID = ?', [$new, $id]);
        audit($admin['ID'], 'Reopen Trip', 'wavedata', $id, ['Status' => $old['Status']], ['Status' => $new]);
    });
}

/* ---------- Expenses (Admin: driver / helper / loading, and may fix driver entries) ---------- */

function admin_add_expense(array $admin, array $in): void
{
    $tripId = v_id($in, 'trip_id');
    $cat = v_category($in, 'Admin');
    $reason = v_reason($in);
    $amount = v_amount($in, 'amount', 'ပမာဏ');
    $key = request_key($in);
    transaction(function () use ($admin, $tripId, $cat, $reason, $amount, $key) {
        lock_trip($tripId);
        if ($key !== null && q('SELECT ID FROM cost WHERE CreatedByID = ? AND RequestKey = ?', [$admin['ID'], $key])->fetch()) return;
        q("INSERT INTO cost (WaveID, CreatedByID, Category, Source, Title, MinusAmount, RequestKey, ApprovalStatus)
           VALUES (?,?,?,'Admin',?,?,?,'Approved')", [$tripId, $admin['ID'], $cat, $reason, $amount, $key]);
        audit($admin['ID'], 'Add Expense', 'cost', (int) db()->lastInsertId(), null, ['WaveID' => $tripId, 'Category' => $cat, 'Title' => $reason, 'MinusAmount' => $amount]);
    });
}

function lock_expense(int $id): array
{
    $c = q('SELECT ID, WaveID, Category, Source, Title, MinusAmount, CreatedByID FROM cost WHERE ID = ? FOR UPDATE', [$id])->fetch();
    if (!$c) throw new AppError('ကုန်ကျစရိတ် မှတ်တမ်း မတွေ့ပါ။', 404);
    return $c;
}

function admin_update_expense(array $admin, array $in): void
{
    $id = v_id($in);
    transaction(function () use ($admin, $id, $in) {
        $old = lock_expense($id);
        $new = ['Category' => v_category($in, $old['Source']), 'Title' => v_reason($in), 'MinusAmount' => v_amount($in, 'amount', 'ပမာဏ')];
        lock_trip((int) $old['WaveID']);
        q('UPDATE cost SET Category = ?, Title = ?, MinusAmount = ? WHERE ID = ?', [$new['Category'], $new['Title'], $new['MinusAmount'], $id]);
        audit($admin['ID'], 'Edit Expense', 'cost', $id, $old, $new);
    });
}

function admin_delete_expense(array $admin, array $in): void
{
    $id = v_id($in);
    transaction(function () use ($admin, $id) {
        $old = lock_expense($id);
        lock_trip((int) $old['WaveID']);
        q('DELETE FROM cost WHERE ID = ?', [$id]);
        audit($admin['ID'], 'Delete Expense', 'cost', $id, $old);
    });
}

function list_expenses(array $in): array
{
    $w = ['1=1'];
    $p = [];
    if (ctype_digit(str_input($in, 'trip_id'))) { $w[] = 'c.WaveID = ?'; $p[] = (int) str_input($in, 'trip_id'); }
    if (($v = str_input($in, 'code')) !== '') { $w[] = "w.TripCode LIKE ? ESCAPE '!'"; $p[] = like($v); }
    if (($v = str_input($in, 'search')) !== '') { $w[] = "(c.Title LIKE ? ESCAPE '!' OR w.DriverName LIKE ? ESCAPE '!')"; array_push($p, like($v), like($v)); }
    if (valid_date($v = str_input($in, 'from'))) { $w[] = 'c.CreatedAt >= ?'; $p[] = "$v 00:00:00"; }
    if (valid_date($v = str_input($in, 'to')))   { $w[] = 'c.CreatedAt <= ?'; $p[] = "$v 23:59:59"; }
    if (in_array($v = str_input($in, 'source'), ['Driver', 'Admin'], true)) { $w[] = 'c.Source = ?'; $p[] = $v; }
    if (($v = str_input($in, 'category')) !== '') { $w[] = 'c.Category = ?'; $p[] = $v; }
    $where = implode(' AND ', $w);
    $from = 'cost c JOIN wavedata w ON w.ID = c.WaveID JOIN users u ON u.ID = c.CreatedByID';
    $res = paginate('c.ID, c.WaveID, c.Category, c.Source, c.Title, c.MinusAmount, c.CreatedAt, w.TripCode, w.DriverName, w.Status, u.DriverName AS CreatedBy',
        $from, $where, $p, 'c.CreatedAt DESC, c.ID DESC', $in);
    $res['sum'] = q("SELECT COALESCE(SUM(c.MinusAmount),0) FROM $from WHERE $where", $p)->fetchColumn();
    return $res;
}

function financial_summary(array $in = []): array
{
    [$where, $p] = trip_filter($in);
    return q("SELECT
                COALESCE(SUM(CASE WHEN t.Status = 'Success' THEN t.Amount ELSE 0 END),0) AS SuccessAmount,
                COALESCE(SUM(CASE WHEN t.Status = 'Success' THEN t.TotalExpense ELSE 0 END),0) AS SuccessExpense,
                COALESCE(SUM(CASE WHEN t.Status = 'Success' THEN t.Total ELSE 0 END),0) AS SuccessTotal,
                COALESCE(SUM(CASE WHEN t.Status = 'Pending' THEN t.Amount ELSE 0 END),0) AS PendingAmount,
                COALESCE(SUM(CASE WHEN t.Status = 'In Progress' THEN t.Amount ELSE 0 END),0) AS InProgressAmount,
                COALESCE(SUM(CASE WHEN t.Status = 'Cancelled' THEN t.Amount ELSE 0 END),0) AS CancelledAmount,
                COALESCE(SUM(CASE WHEN t.Status = 'Cancelled' THEN t.TotalExpense ELSE 0 END),0) AS CancelledExpense,
                COALESCE(SUM(CASE WHEN t.Status = 'Cancelled' THEN t.Total ELSE 0 END),0) AS CancelledTotal,
                COALESCE(SUM(t.Amount),0) AS TotalAmount,
                COALESCE(SUM(t.TotalExpense),0) AS TotalExpense,
                COALESCE(SUM(t.DriverExpense),0) AS DriverExpense,
                COALESCE(SUM(t.AdminExpense),0) AS AdminExpense
              FROM wavesummary t WHERE $where", $p)->fetch();
}

/** Returns ['columns' => [key => [label, type]], 'rows' => [...]] */
function build_report(string $type, array $in): array
{
    unset($in['status']);
    $money = fn(string $l) => [$l, 'money'];
    $text  = fn(string $l) => [$l, 'text'];
    $tripCols = ['TripCode' => $text('ခရီးစဉ်အမှတ်'), 'DriverName' => $text('ယာဉ်မောင်း'), 'CarNumber' => $text('ကားနံပါတ်'),
        'StartDate' => $text('စတင်ရက်'), 'EndDate' => $text('ပြီးဆုံးရက်'), 'Start' => $text('From City'), 'End' => $text('To City'),
        'Amount' => $money('ပမာဏ'), 'TotalExpense' => $money('ကုန်ကျစရိတ်'), 'Total' => $money('အသားတင်'), 'Status' => ['အခြေအနေ', 'status']];
    $groupSql = "COUNT(*) AS Trips,
        SUM(CASE WHEN t.Status = 'Success' THEN 1 ELSE 0 END) AS Success,
        SUM(CASE WHEN t.Status = 'Cancelled' THEN 1 ELSE 0 END) AS Cancelled,
        SUM(CASE WHEN t.Status = 'Success' THEN t.Amount ELSE 0 END) AS Amount,
        SUM(CASE WHEN t.Status = 'Success' THEN t.TotalExpense ELSE 0 END) AS TotalExpense,
        SUM(CASE WHEN t.Status = 'Success' THEN t.Total ELSE 0 END) AS SuccessTotal";
    $groupCols = ['Trips' => $text('ခရီးစဉ်အရေအတွက်'), 'Success' => $text('အောင်မြင်ပြီး'), 'Cancelled' => $text('ပယ်ဖျက်ပြီး'),
        'Amount' => $money('အောင်မြင်ပြီး ဝင်ငွေ'), 'TotalExpense' => $money('အောင်မြင်ပြီး ကုန်ကျစရိတ်'), 'SuccessTotal' => $money('အောင်မြင်ပြီး အသားတင်')];

    switch ($type) {
        case 'daily':
        case 'monthly':
            [$w, $p] = trip_filter($in);
            $period = $type === 'daily' ? 't.StartDate' : 'SUBSTR(t.StartDate, 1, 7)';
            $rows = q("SELECT $period AS Period, $groupSql FROM wavesummary t WHERE $w GROUP BY $period ORDER BY Period DESC", $p)->fetchAll();
            return ['columns' => ['Period' => $text($type === 'daily' ? 'ရက်စွဲ' : 'လ')] + $groupCols, 'rows' => $rows];
        case 'driver':
            [$w, $p] = trip_filter($in);
            $rows = q("SELECT MAX(t.DriverName) AS DriverName, $groupSql FROM wavesummary t
                       WHERE $w AND t.DriverID IS NOT NULL GROUP BY t.DriverID ORDER BY SuccessTotal DESC", $p)->fetchAll();
            return ['columns' => ['DriverName' => $text('ယာဉ်မောင်း')] + $groupCols, 'rows' => $rows];
        case 'car':
            [$w, $p] = trip_filter($in);
            $rows = q("SELECT CONCAT(MAX(t.CarNumber), CASE WHEN MAX(t.CarType) IS NULL OR MAX(t.CarType) = '' THEN '' ELSE CONCAT(' (', MAX(t.CarType), ')') END) AS CarNumber, $groupSql
                       FROM wavesummary t WHERE $w AND t.CarID IS NOT NULL GROUP BY t.CarID ORDER BY SuccessTotal DESC", $p)->fetchAll();
            return ['columns' => ['CarNumber' => $text('ကား')] + $groupCols, 'rows' => $rows];
        case 'success':
        case 'cancelled':
            [$w, $p] = trip_filter(['status' => ucfirst($type)] + $in);
            $rows = q("SELECT t.* FROM wavesummary t WHERE $w ORDER BY t.StartDate DESC, t.TripID DESC", $p)->fetchAll();
            if ($type === 'cancelled') $tripCols['CancelReason'] = $text('ပယ်ဖျက်ရသည့် အကြောင်းရင်း');
            return ['columns' => $tripCols, 'rows' => $rows];
        case 'expense':
            // Date range applies to the day the expense was recorded
            $w = ['1=1']; $p = [];
            if (valid_date($v = str_input($in, 'from'))) { $w[] = 'c.CreatedAt >= ?'; $p[] = "$v 00:00:00"; }
            if (valid_date($v = str_input($in, 'to')))   { $w[] = 'c.CreatedAt <= ?'; $p[] = "$v 23:59:59"; }
            if (ctype_digit(str_input($in, 'driver_id'))) { $w[] = 'w.DriverID = ?'; $p[] = (int) str_input($in, 'driver_id'); }
            $rows = q('SELECT c.CreatedAt, w.TripCode, w.DriverName, w.Status, c.Source, c.Category, c.Title, c.MinusAmount, u.DriverName AS CreatedBy
                       FROM cost c JOIN wavedata w ON w.ID = c.WaveID JOIN users u ON u.ID = c.CreatedByID
                       WHERE ' . implode(' AND ', $w) . ' ORDER BY c.CreatedAt DESC, c.ID DESC', $p)->fetchAll();
            foreach ($rows as &$r) {
                $r['Category'] = expense_category_label((string) $r['Category']);
                $r['Source'] = $r['Source'] === 'Admin' ? 'Admin' : 'ယာဉ်မောင်း';
            }
            unset($r);
            return ['columns' => ['CreatedAt' => $text('မှတ်တမ်းတင်သည့်ရက်'), 'TripCode' => $text('ခရီးစဉ်အမှတ်'), 'DriverName' => $text('ယာဉ်မောင်း'),
                'Status' => ['ခရီးစဉ်အခြေအနေ', 'status'], 'Source' => $text('ထည့်သွင်းသူ အမျိုးအစား'), 'Category' => $text('အမျိုးအစား'),
                'Title' => $text('အကြောင်းအရင်း'), 'CreatedBy' => $text('ထည့်သွင်းသူ'), 'MinusAmount' => $money('ပမာဏ')], 'rows' => $rows];
        case 'financial':
            $s = financial_summary($in);
            $labels = ['SuccessAmount' => 'အောင်မြင်ပြီး ခရီးစဉ် ဝင်ငွေ', 'SuccessExpense' => 'အောင်မြင်ပြီး ခရီးစဉ် ကုန်ကျစရိတ်',
                'SuccessTotal' => 'အောင်မြင်ပြီး ခရီးစဉ် အသားတင်', 'PendingAmount' => 'စောင့်ဆိုင်းဆဲ ခရီးစဉ် ပမာဏ',
                'InProgressAmount' => 'ပြေးဆွဲနေဆဲ ခရီးစဉ် ပမာဏ', 'CancelledAmount' => 'ပယ်ဖျက်ပြီး ခရီးစဉ် ပမာဏ',
                'DriverExpense' => 'ယာဉ်မောင်းထည့်သော ကုန်ကျစရိတ် (အားလုံး)', 'AdminExpense' => 'စီမံခန့်ခွဲသူ ထည့်သော ကုန်ကျစရိတ် (အားလုံး)'];
            $rows = [];
            foreach ($labels as $k => $l) $rows[] = ['Item' => $l, 'Value' => $s[$k]];
            return ['columns' => ['Item' => $text('အမျိုးအစား'), 'Value' => $money('ပမာဏ')], 'rows' => $rows];
    }
    throw new AppError('အစီရင်ခံစာ အမျိုးအစား မသိရှိပါ။');
}
