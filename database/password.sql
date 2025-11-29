-- Migration: add must_reset_password to admin, agent, customer
ALTER TABLE `admin` ADD COLUMN IF NOT EXISTS `must_reset_password` TINYINT(1) DEFAULT 0;
ALTER TABLE `agent` ADD COLUMN IF NOT EXISTS `must_reset_password` TINYINT(1) DEFAULT 0;
ALTER TABLE `customer` ADD COLUMN IF NOT EXISTS `must_reset_password` TINYINT(1) DEFAULT 0;

-- Optionally mark test accounts to require password reset (uncomment to enable)
-- UPDATE admin SET must_reset_password = 1 WHERE username IN ('admin','testadmin');
-- UPDATE agent SET must_reset_password = 1 WHERE username = 'testagent';
-- UPDATE customer SET must_reset_password = 1 WHERE username = 'testcustomer';
