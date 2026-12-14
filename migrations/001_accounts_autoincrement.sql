-- Make accounts.account_id an AUTO_INCREMENT primary key.
-- Run as a MySQL admin (the app user 'scanner' intentionally lacks ALTER):
--   sudo mysql lannie_db < migrations/001_accounts_autoincrement.sql
ALTER TABLE `accounts`
  MODIFY `account_id` int NOT NULL AUTO_INCREMENT,
  DROP INDEX `account_id_2`,
  ADD PRIMARY KEY (`account_id`);
