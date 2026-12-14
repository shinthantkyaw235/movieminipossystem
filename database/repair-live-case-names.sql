-- Run ONCE in phpMyAdmin with zfqixlsz_movingpos selected.
-- This preserves all rows and restores the original lowercase names expected by the corrected PHP code.
-- Do NOT import database/schema.sql into the existing live database.
RENAME TABLE `Users` TO `users`, `LoginAttempts` TO `loginattempts`;
