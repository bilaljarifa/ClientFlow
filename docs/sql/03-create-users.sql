USE clientflow;

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('freelancer', 'client', 'admin') NOT NULL,
    account_status ENUM('active', 'disabled') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

DESCRIBE users;
