-- Kit Issue component migration
-- For an EXISTING issue_voucher_system database that predates the Kit Issue
-- module. Fresh installs should run database/schema.sql instead (it already
-- includes this table).
--
-- Requires the users and locations tables to exist. If this fails with
-- "errno: 150 Foreign key constraint is incorrectly formed", your users.id /
-- locations.id columns use a different type (e.g. INT UNSIGNED): change the
-- issued_by, from_office and to_office columns below to that same type.

USE issue_voucher_system;

-- ---------------------------------------------------------------------
-- kit_issues: toolkit hand-overs (modules/kit-issues)
-- Recipient is free text because technicians may not have logins.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS kit_issues (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    kit_issue_no          VARCHAR(20)  NOT NULL,      -- e.g. KIT2026-04821
    issue_date            DATE         NOT NULL,
    issued_by             INT NOT NULL,
    received_by_name      VARCHAR(100) NOT NULL,
    toolkit_description   TEXT         NOT NULL,
    quantity              INT NOT NULL DEFAULT 1,
    from_office           INT NOT NULL,
    to_office             INT NOT NULL,
    kit_condition         ENUM('New','Old','Repairable','Good','Damaged') NOT NULL DEFAULT 'Good',
    expected_return_date  DATE         DEFAULT NULL,
    actual_return_date    DATE         DEFAULT NULL,
    remarks               TEXT         DEFAULT NULL,
    status                ENUM('issued','returned') NOT NULL DEFAULT 'issued',
    created_at            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_kit_issue_no (kit_issue_no),
    KEY idx_kit_status (status),
    KEY idx_kit_condition (kit_condition),
    KEY idx_kit_created_at (created_at),
    CONSTRAINT fk_kit_issued_by   FOREIGN KEY (issued_by)   REFERENCES users(id)     ON DELETE RESTRICT,
    CONSTRAINT fk_kit_from_office FOREIGN KEY (from_office) REFERENCES locations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_kit_to_office   FOREIGN KEY (to_office)   REFERENCES locations(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
