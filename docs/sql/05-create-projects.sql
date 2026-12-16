USE clientflow;

CREATE TABLE projects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    status ENUM('planned', 'in_progress', 'completed') NOT NULL DEFAULT 'planned',
    due_date DATE,
    CONSTRAINT fk_projects_client
        FOREIGN KEY (client_id) REFERENCES clients (id)
) ENGINE=InnoDB;

SHOW CREATE TABLE projects;
