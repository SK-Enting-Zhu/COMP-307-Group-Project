-- Yvan Yin - 261238020
-- extra column of the clubs table for Create Club (registerclub.php)
-- run shared.sql before this one (same database)
-- run it only once - running it again gives a "duplicate column" error
-- the tags ("Music,Chess,Film") and the image of a club are in shared.sql already

-- founded = the day the club was created on McClub
ALTER TABLE clubs
	ADD founded DATE;
