ALTER TABLE users
    ADD COLUMN IF NOT EXISTS temporary_password_required TINYINT(1) NOT NULL DEFAULT 0;
