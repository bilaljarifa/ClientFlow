USE clientflow;

CREATE TABLE clients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    display_name VARCHAR(255) NOT NULL,
    contact_email VARCHAR(255),
    billing_address TEXT,
    owner_id BIGINT UNSIGNED NOT NULL,
    portal_user_id BIGINT UNSIGNED UNIQUE,
    CONSTRAINT fk_clients_owner
        FOREIGN KEY (owner_id) REFERENCES users (id),
    CONSTRAINT fk_clients_portal_user
        FOREIGN KEY (portal_user_id) REFERENCES users (id)
) ENGINE=InnoDB;

SHOW CREATE TABLE clients;
