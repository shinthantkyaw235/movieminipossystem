-- Moving Service POS production schema (workflow v2: Admin manages trips, Driver records expenses).
-- MariaDB 10.4+ / MySQL 8+. Import ONLY into a new, empty database.
-- For the EXISTING live database use database/migration-v2-workflow.sql instead.
-- All table and view identifiers are lowercase for Linux shared-host compatibility.

CREATE TABLE `users` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `DriverName` varchar(100) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `PasswordHash` varchar(255) NOT NULL,
  `Role` enum('Admin','Driver') NOT NULL DEFAULT 'Driver',
  `IsActive` tinyint(1) NOT NULL DEFAULT 1,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_users_username` (`Username`),
  KEY `idx_users_role` (`Role`,`IsActive`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cars` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `CarNumber` varchar(30) NOT NULL,
  `CarType` varchar(60) NOT NULL DEFAULT '',
  `IsActive` tinyint(1) NOT NULL DEFAULT 1,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_car_number` (`CarNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `wavedata` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `TripCode` varchar(30) NOT NULL,
  `Location` varchar(150) NOT NULL DEFAULT '',
  `DriverID` int(10) UNSIGNED DEFAULT NULL,
  `DriverName` varchar(100) DEFAULT NULL,
  `CarID` int(10) UNSIGNED DEFAULT NULL,
  `CarNumber` varchar(30) DEFAULT NULL,
  `CarType` varchar(60) DEFAULT NULL,
  `StartDate` date NOT NULL,
  `EndDate` date DEFAULT NULL,
  `Start` varchar(100) NOT NULL,
  `End` varchar(100) NOT NULL,
  `Description` varchar(255) DEFAULT NULL,
  `Amount` decimal(15,2) NOT NULL,
  `Status` enum('Pending','In Progress','Success','Cancelled') NOT NULL DEFAULT 'Pending',
  `CancelReason` varchar(255) DEFAULT NULL,
  `AssignedAt` datetime DEFAULT NULL,
  `CreatedByID` int(10) UNSIGNED DEFAULT NULL,
  `RequestKey` varchar(40) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_wave_code` (`TripCode`),
  UNIQUE KEY `uq_wave_request` (`CreatedByID`,`RequestKey`),
  KEY `idx_wave_driver_status` (`DriverID`,`Status`),
  KEY `idx_wave_status` (`Status`),
  KEY `idx_wave_startdate` (`StartDate`),
  KEY `idx_wave_car` (`CarNumber`),
  KEY `idx_wave_car_id` (`CarID`),
  KEY `idx_wave_created` (`CreatedAt`),
  CONSTRAINT `fk_wave_driver` FOREIGN KEY (`DriverID`) REFERENCES `users` (`ID`),
  CONSTRAINT `fk_wave_car` FOREIGN KEY (`CarID`) REFERENCES `cars` (`ID`),
  CONSTRAINT `fk_wave_created_by` FOREIGN KEY (`CreatedByID`) REFERENCES `users` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Expenses. Source = who entered it. Driver categories: toll, food, fuel, repair, labor, other.
-- Admin categories: driver, helper, loading. Title holds the reason. ApprovalStatus is unused (kept for old data).
CREATE TABLE `cost` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `WaveID` int(10) UNSIGNED NOT NULL,
  `CreatedByID` int(10) UNSIGNED NOT NULL,
  `Category` varchar(30) NOT NULL DEFAULT 'other',
  `Source` enum('Driver','Admin') NOT NULL DEFAULT 'Driver',
  `Title` varchar(150) NOT NULL DEFAULT '',
  `MinusAmount` decimal(15,2) NOT NULL,
  `ApprovalStatus` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Approved',
  `ReviewedAt` datetime DEFAULT NULL,
  `ReviewedByID` int(10) UNSIGNED DEFAULT NULL,
  `ReviewNote` varchar(255) DEFAULT NULL,
  `RequestKey` varchar(40) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_cost_request` (`CreatedByID`,`RequestKey`),
  KEY `idx_cost_wave` (`WaveID`),
  KEY `idx_cost_created` (`CreatedAt`),
  KEY `idx_cost_source` (`Source`),
  KEY `fk_cost_reviewed_by` (`ReviewedByID`),
  CONSTRAINT `fk_cost_reviewed_by` FOREIGN KEY (`ReviewedByID`) REFERENCES `users` (`ID`),
  CONSTRAINT `fk_cost_user` FOREIGN KEY (`CreatedByID`) REFERENCES `users` (`ID`),
  CONSTRAINT `fk_cost_wave` FOREIGN KEY (`WaveID`) REFERENCES `wavedata` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `auditlog` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `UserID` int(10) UNSIGNED NOT NULL,
  `Action` varchar(60) NOT NULL,
  `TableName` varchar(60) NOT NULL,
  `RecordID` int(10) UNSIGNED NOT NULL,
  `OldValue` text DEFAULT NULL,
  `NewValue` text DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `idx_audit_record` (`TableName`,`RecordID`),
  KEY `idx_audit_created` (`CreatedAt`),
  KEY `fk_audit_user` (`UserID`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`UserID`) REFERENCES `users` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `loginattempts` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `Username` varchar(50) NOT NULL,
  `IpAddress` varchar(45) NOT NULL,
  `AttemptedAt` datetime NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `idx_attempt_user` (`Username`,`IpAddress`,`AttemptedAt`),
  KEY `idx_attempt_ip` (`IpAddress`,`AttemptedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `UserID` int(10) UNSIGNED NOT NULL,
  `SessionTokenHash` char(64) NOT NULL,
  `ExpiresAt` datetime NOT NULL,
  `RevokedAt` datetime DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_session_token` (`SessionTokenHash`),
  KEY `idx_session_user` (`UserID`),
  KEY `idx_session_expires` (`ExpiresAt`),
  CONSTRAINT `fk_session_user` FOREIGN KEY (`UserID`) REFERENCES `users` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `trip_assignment_history` (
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

CREATE TABLE `tripsequence` (
  `SeqDate` date NOT NULL,
  `LastNo` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`SeqDate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per trip with all expenses added up (no approval step: every expense counts).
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
