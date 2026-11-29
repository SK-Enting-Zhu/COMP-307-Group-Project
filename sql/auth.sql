-- ENTING ZHU, 261227322
-- Expiry time for login tickets used by check.php and auth.php 
-- NULL = user has not logged in yet
-- run only once. running it again gives a "Duplicate column" error

ALTER TABLE users ADD ticket_expires DATETIME;
