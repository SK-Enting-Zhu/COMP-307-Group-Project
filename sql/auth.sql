-- ENTING ZHU, 261227322
-- Expiry time for login tickets used by check.php and auth.php 
-- NULL = user has no ticket 
--      logged out or is not logged in
-- ran only once. Running multiple times creates duplicates

ALTER TABLE users ADD ticket_expires DATETIME;