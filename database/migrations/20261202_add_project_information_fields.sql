ALTER TABLE projects
    ADD COLUMN foundation_type VARCHAR(150) NULL,
    ADD COLUMN project_width DECIMAL(12, 2) NULL,
    ADD COLUMN project_length DECIMAL(12, 2) NULL,
    ADD COLUMN project_height DECIMAL(12, 2) NULL,
    ADD COLUMN floor_height DECIMAL(12, 2) NULL,
    ADD COLUMN room_layout TEXT NULL,
    ADD COLUMN awarding_ministry VARCHAR(150) NULL,
    ADD COLUMN awarding_department VARCHAR(255) NULL,
    ADD COLUMN start_date DATE NULL,
    ADD COLUMN end_date DATE NULL;

ALTER TABLE project_budgets
    ADD COLUMN proposed_fund DECIMAL(18, 2) NULL,
    ADD COLUMN approved_amount_millions DECIMAL(18, 2) NULL,
    ADD COLUMN funding_organization VARCHAR(255) NULL,
    ADD COLUMN fund_title VARCHAR(150) NULL,
    ADD COLUMN returned_to_department TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE project_developers
    ADD COLUMN pic_email VARCHAR(190) NULL;
