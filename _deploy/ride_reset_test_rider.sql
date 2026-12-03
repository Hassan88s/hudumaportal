-- ---------------------------------------------------------------------------
-- Wipe one rider so they can go through the whole thing from scratch.
--
-- Deletes the rider row, their packages, their offers and their trips. The
-- user account itself is kept: they sign in as before and are offered the
-- rider application again, as a new applicant.
--
-- HOW TO USE
--   1. Put the account's email in @email below.
--   2. Run PART 1 on its own first. It shows exactly what will go.
--   3. Happy with it? Run PART 2.
--
-- Works whether or not ride_offers exists yet, so it does not matter whether
-- /system-upgrade/ has been run on this database first. Anything referring to
-- that table is guarded and reports itself as skipped when it is not there.
--
-- There are no foreign keys on these tables, so nothing cascades: the order
-- below is deliberate and deletes children before parents.
--
-- NOT REVERSIBLE. Take a dump first if the account has anything you want:
--   mysqldump -u USER -p DB riders rider_subscriptions ride_offers rides > ride_backup.sql
-- ---------------------------------------------------------------------------

SET @email := 'champ.seller@example.com';   -- <<< the account to reset

SELECT DATABASE() AS running_against_this_database;

SET @user_id  := (SELECT id FROM users WHERE email = @email LIMIT 1);
SET @rider_id := (SELECT id FROM riders WHERE user_id = @user_id LIMIT 1);

SET @has_offers := (SELECT COUNT(*) FROM information_schema.TABLES
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ride_offers');

-- ========================= PART 1: LOOK, CHANGE NOTHING ====================
-- Run everything down to the PART 2 banner on its own first.

SELECT @email AS email, @user_id AS user_id, @rider_id AS rider_id,
       IF(@has_offers = 1, 'yes', 'no - run /system-upgrade/ when you want offers') AS ride_offers_table,
       CASE
         WHEN @user_id IS NULL  THEN 'NO SUCH USER - nothing will be deleted'
         WHEN @rider_id IS NULL THEN 'user exists but is not a rider - only their trips as a passenger would go'
         ELSE 'ready'
       END AS state;

SELECT 'rider row'          AS what, COUNT(*) AS rows_to_delete FROM riders              WHERE id = @rider_id
UNION ALL
SELECT 'their packages',          COUNT(*) FROM rider_subscriptions WHERE rider_id = @rider_id
UNION ALL
SELECT 'trips they carried',      COUNT(*) FROM rides               WHERE rider_id = @rider_id
UNION ALL
SELECT 'trips they booked',       COUNT(*) FROM rides               WHERE passenger_id = @user_id;

-- Offers, only if that table has been created yet.
SET @sql := IF(@has_offers = 1,
    'SELECT ''offers they sent'' AS what, COUNT(*) AS rows_to_delete
       FROM ride_offers WHERE rider_id = @rider_id',
    'SELECT ''offers they sent'' AS what, ''skipped - no ride_offers table'' AS rows_to_delete');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ============================ PART 2: DELETE ===============================
-- One transaction: either all of it happens or none of it does.

START TRANSACTION;

-- Offers on trips this account booked or carried, whoever sent them, and
-- offers this rider sent on anybody else's trips. First, because an offer
-- pointing at a deleted trip is worse than no offer at all.
SET @sql := IF(@has_offers = 1,
    'DELETE o FROM ride_offers o JOIN rides r ON r.id = o.ride_id
      WHERE r.passenger_id = @user_id OR r.rider_id = @rider_id',
    'DO 0');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF(@has_offers = 1,
    'DELETE FROM ride_offers WHERE rider_id = @rider_id',
    'DO 0');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Their trips, both sides.
DELETE FROM rides WHERE passenger_id = @user_id;
DELETE FROM rides WHERE rider_id = @rider_id;

-- Packages they bought.
DELETE FROM rider_subscriptions WHERE rider_id = @rider_id;

-- And the rider row itself. This is what lets them apply again.
DELETE FROM riders WHERE id = @rider_id;

COMMIT;

-- ============================= PART 3: CHECK ===============================
-- Every count must read 0.

SELECT 'rider row'      AS what, COUNT(*) AS should_be_zero FROM riders              WHERE user_id = @user_id
UNION ALL SELECT 'packages',      COUNT(*) FROM rider_subscriptions WHERE rider_id = @rider_id
UNION ALL SELECT 'trips carried', COUNT(*) FROM rides               WHERE rider_id = @rider_id
UNION ALL SELECT 'trips booked',  COUNT(*) FROM rides               WHERE passenger_id = @user_id;

SET @sql := IF(@has_offers = 1,
    'SELECT ''offers'' AS what, COUNT(*) AS should_be_zero FROM ride_offers WHERE rider_id = @rider_id',
    'SELECT ''offers'' AS what, ''skipped - no ride_offers table'' AS should_be_zero');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- The account is still there, and no longer a rider.
SELECT id, username, email, user_type, user_status FROM users WHERE id = @user_id;
