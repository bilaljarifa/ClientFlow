CREATE DATABASE IF NOT EXISTS clientflow
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE clientflow;

-- The result should show clientflow alongside the running server's version.
SELECT DATABASE() AS database_name, VERSION() AS server_version;
