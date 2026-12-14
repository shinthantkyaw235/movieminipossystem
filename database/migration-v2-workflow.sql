-- Moving Service POS: workflow v2 migration for the EXISTING live database.
-- 1) BACK UP FIRST: phpMyAdmin -> Export -> Quick -> Go.
-- 2) Select the live database (zfqixlsz_movingpos) and run this file ONCE (Import or paste into SQL tab).
-- 3) Existing trips, expenses, users and logs are kept. Nothing is deleted.
-- Needs the lowercase table names (run repair-live-case-names.sql first if you have not).

-- Cars master list (Car ID, Car Number, Car Type)
CREATE TABLE IF NOT EXISTS `cars` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `CarNumber` varchar(30) NOT NULL,
  `CarType` varchar(60) NOT NULL DEFAULT '',
  `IsActive` tinyint(1) NOT NULL DEFAULT 1,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_car_number` (`CarNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Views depend on wavedata/cost, so drop them first
DROP VIEW IF EXISTS `totleamount`;
DROP VIEW IF EXISTS `wavesummary`;

-- Trips: a trip is created by Admin before a driver/car is chosen
ALTER TABLE `wavedata` DROP FOREIGN KEY `fk_wave_driver`;
ALTER TABLE `wavedata` DROP INDEX `uq_wave_request`;

ALTER TABLE `wavedata`
  MODIFY `DriverID` int(10) UNSIGNED NULL,
  MODIFY `DriverName` varchar(100) NULL,
  MODIFY `CarNumber` varchar(30) NULL,
  ADD COLUMN `Location` varchar(150) NOT NULL DEFAULT '' AFTER `TripCode`,
  ADD COLUMN `CarID` int(10) UNSIGNED NULL AFTER `DriverName`,
  ADD COLUMN `CarType` varchar(60) NULL AFTER `CarNumber`,
  ADD COLUMN `Description` varchar(255) NULL AFTER `End`,
  ADD COLUMN `AssignedAt` datetime NULL AFTER `CancelReason`,
  ADD COLUMN `CreatedByID` int(10) UNSIGNED NULL AFTER `AssignedAt`;

-- Old trips were created by their driver
UPDATE `wavedata` SET `CreatedByID` = `DriverID` WHERE `CreatedByID` IS NULL;

-- Turn the car numbers already used into car records and link them
INSERT IGNORE INTO `cars` (`CarNumber`, `CarType`)
  SELECT DISTINCT `CarNumber`, '' FROM `wavedata` WHERE `CarNumber` IS NOT NULL AND `CarNumber` <> '';
UPDATE `wavedata` w JOIN `cars` c ON c.`CarNumber` = w.`CarNumber` SET w.`CarID` = c.`ID`;

-- Old "Pending" trips already had a driver and car, so they count as assigned (In Progress) now
UPDATE `wavedata` SET `Status` = 'In Progress', `AssignedAt` = `CreatedAt`
  WHERE `Status` = 'Pending' AND `DriverID` IS NOT NULL;
UPDATE `wavedata` SET `AssignedAt` = `CreatedAt`
  WHERE `AssignedAt` IS NULL AND `DriverID` IS NOT NULL;

ALTER TABLE `wavedata`
  ADD KEY `idx_wave_car_id` (`CarID`),
  ADD UNIQUE KEY `uq_wave_request` (`CreatedByID`,`RequestKey`),
  ADD CONSTRAINT `fk_wave_driver` FOREIGN KEY (`DriverID`) REFERENCES `users` (`ID`),
  ADD CONSTRAINT `fk_wave_car` FOREIGN KEY (`CarID`) REFERENCES `cars` (`ID`),
  ADD CONSTRAINT `fk_wave_created_by` FOREIGN KEY (`CreatedByID`) REFERENCES `users` (`ID`);

-- Expenses: category + reason (Title) + amount, and who entered it
ALTER TABLE `cost`
  MODIFY `Title` varchar(150) NOT NULL DEFAULT '',
  MODIFY `ApprovalStatus` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  ADD COLUMN `Category` varchar(30) NOT NULL DEFAULT 'other' AFTER `CreatedByID`,
  ADD COLUMN `Source` enum('Driver','Admin') NOT NULL DEFAULT 'Driver' AFTER `Category`,
  ADD KEY `idx_cost_source` (`Source`);

UPDATE `cost` c JOIN `users` u ON u.`ID` = c.`CreatedByID`
  SET c.`Source` = CASE WHEN u.`Role` = 'Admin' THEN 'Admin' ELSE 'Driver' END;

-- Approval was removed: every expense now counts toward the trip total.
-- Old rows that were still Pending/Rejected are marked Approved so nothing is hidden.
-- (If you want old REJECTED rows gone instead, delete them yourself before this line.)
UPDATE `cost` SET `ApprovalStatus` = 'Approved' WHERE `ApprovalStatus` <> 'Approved';

-- Views without the payment-confirm and approval logic
CREATE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `wavesummary` AS
SELECT
  `w`.`ID` AS `TripID`, `w`.`TripCode` AS `TripCode`, `w`.`Location` AS `Location`,
  `w`.`DriverID` AS `DriverID`, `w`.`DriverName` AS `DriverName`,
  `w`.`CarID` AS `CarID`, `w`.`CarNumber` AS `CarNumber`, `w`.`CarType` AS `CarType`,
  `w`.`StartDate` AS `StartDate`, `w`.`EndDate` AS `EndDate`,
  `w`.`Start` AS `Start`, `w`.`End` AS `End`, `w`.`Description` AS `Description`,
  `w`.`Amount` AS `Amount`,
  COALESCE(SUM(`c`.`MinusAmount`), 0) AS `TotalExpense`,
  COALESCE(SUM(CASE WHEN `c`.`Source` = 'Driver' THEN `c`.`MinusAmount` ELSE 0 END), 0) AS `DriverExpense`,
  COALESCE(SUM(CASE WHEN `c`.`Source` = 'Admin' THEN `c`.`MinusAmount` ELSE 0 END), 0) AS `AdminExpense`,
  `w`.`Amount` - COALESCE(SUM(`c`.`MinusAmount`), 0) AS `Total`,
  `w`.`Status` AS `Status`, `w`.`CancelReason` AS `CancelReason`,
  `w`.`AssignedAt` AS `AssignedAt`, `w`.`CreatedAt` AS `CreatedAt`
FROM `wavedata` AS `w`
LEFT JOIN `cost` AS `c` ON `c`.`WaveID` = `w`.`ID`
GROUP BY
  `w`.`ID`, `w`.`TripCode`, `w`.`Location`, `w`.`DriverID`, `w`.`DriverName`,
  `w`.`CarID`, `w`.`CarNumber`, `w`.`CarType`, `w`.`StartDate`, `w`.`EndDate`,
  `w`.`Start`, `w`.`End`, `w`.`Description`, `w`.`Amount`,
  `w`.`Status`, `w`.`CancelReason`, `w`.`AssignedAt`, `w`.`CreatedAt`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `totleamount` AS
SELECT COALESCE(SUM(`wavesummary`.`Total`), 0) AS `TotleAmount`
FROM `wavesummary`
WHERE `wavesummary`.`Status` = 'Success';

-- The old columns wavedata.PaymentStatus / PaymentConfirmed* are no longer used by the app.
-- They are left in place (harmless, keeps your history). They can be dropped later if you wish.


-- Assignment history and safer reassignment controls (safe to run more than once).
CREATE TABLE IF NOT EXISTS `trip_assignment_history` (
  `ID` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `TripID` int(10) UNSIGNED NOT NULL,
  `OldDriverID` int(10) UNSIGNED DEFAULT NULL,
  `NewDriverID` int(10) UNSIGNED DEFAULT NULL,
  `OldCarID` int(10) UNSIGNED DEFAULT NULL,
  `NewCarID` int(10) UNSIGNED DEFAULT NULL,
  `Action` enum('Assign','Reassign','Unassign') NOT NULL,
  `Reason` varchar(255) DEFAULT NULL,
  `ChangedByID` int(10) UNSIGNED DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `idx_assignment_trip` (`TripID`,`CreatedAt`),
  KEY `idx_assignment_driver` (`NewDriverID`),
  CONSTRAINT `fk_assignment_trip` FOREIGN KEY (`TripID`) REFERENCES `wavedata` (`ID`),
  CONSTRAINT `fk_assignment_actor` FOREIGN KEY (`ChangedByID`) REFERENCES `users` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Record the current assignment as the baseline for trips already running.
INSERT INTO `trip_assignment_history` (`TripID`,`OldDriverID`,`NewDriverID`,`OldCarID`,`NewCarID`,`Action`,`Reason`,`ChangedByID`)
SELECT w.`ID`, NULL, w.`DriverID`, NULL, w.`CarID`, 'Assign', 'Migration baseline', NULL
FROM `wavedata` w
WHERE w.`Status` = 'In Progress' AND w.`DriverID` IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `trip_assignment_history` h WHERE h.`TripID` = w.`ID`);
