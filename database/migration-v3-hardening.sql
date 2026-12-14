-- Moving Service POS v3 hardening migration.
-- Apply to an existing database that already has workflow-v2 tables.
-- BACK UP THE DATABASE FIRST. This migration does not delete or rewrite trips/expenses.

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

-- Keep a read-only baseline for current assignments that predate this release.
-- ChangedByID is NULL because the original actor cannot be reconstructed reliably.
INSERT INTO `trip_assignment_history`
  (`TripID`,`OldDriverID`,`NewDriverID`,`OldCarID`,`NewCarID`,`Action`,`Reason`,`ChangedByID`)
SELECT w.`ID`, NULL, w.`DriverID`, NULL, w.`CarID`, 'Assign', 'v3 migration baseline', NULL
FROM `wavedata` w
WHERE w.`Status` = 'In Progress'
  AND w.`DriverID` IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM `trip_assignment_history` h
    WHERE h.`TripID` = w.`ID`
  );
