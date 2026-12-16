USE clientflow;
START TRANSACTION;

-- A disabled practice account owns Omar's client record.
INSERT INTO users (name, email, password, role, account_status)
VALUES ('Practice freelancer', CONCAT(UUID(), '@example.invalid'), '!', 'freelancer', 'disabled');
SET @freelancer_id = LAST_INSERT_ID();

INSERT INTO clients (display_name, owner_id)
VALUES ('Omar', @freelancer_id);
SET @omar_id = LAST_INSERT_ID();

-- The project belongs to the client we just created.
INSERT INTO projects (client_id, name)
VALUES (@omar_id, 'Logo design');

SELECT clients.display_name AS client, projects.name AS project, projects.status
FROM projects
JOIN clients ON clients.id = projects.client_id
WHERE clients.id = @omar_id;

-- Clear the practice rows after displaying the result.
ROLLBACK;
