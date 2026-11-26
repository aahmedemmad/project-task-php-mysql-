-- Run in phpMyAdmin > SQL as an account allowed to CREATE USER and GRANT.
-- The project connects through localhost; create both host variants to avoid host-matching issues.
CREATE DATABASE IF NOT EXISTS ecommerce
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'ecommerce_app'@'localhost'
  IDENTIFIED BY 'ChangeThisLocalPassword!';
ALTER USER 'ecommerce_app'@'localhost'
  IDENTIFIED BY 'ChangeThisLocalPassword!';
GRANT ALL PRIVILEGES ON ecommerce.* TO 'ecommerce_app'@'localhost';

CREATE USER IF NOT EXISTS 'ecommerce_app'@'127.0.0.1'
  IDENTIFIED BY 'ChangeThisLocalPassword!';
ALTER USER 'ecommerce_app'@'127.0.0.1'
  IDENTIFIED BY 'ChangeThisLocalPassword!';
GRANT ALL PRIVILEGES ON ecommerce.* TO 'ecommerce_app'@'127.0.0.1';

FLUSH PRIVILEGES;
