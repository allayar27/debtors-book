CREATE DATABASE IF NOT EXISTS debtors_book_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'debtors_book_testing'@'%' IDENTIFIED BY 'local-testing-only';
GRANT ALL PRIVILEGES ON debtors_book_testing.* TO 'debtors_book_testing'@'%';
