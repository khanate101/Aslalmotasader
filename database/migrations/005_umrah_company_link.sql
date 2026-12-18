-- Safe additive migration: connect Umrah packages to companies without deleting existing records.
ALTER TABLE umrah_programs ADD COLUMN company_id BIGINT UNSIGNED NULL AFTER id;
ALTER TABLE umrah_programs ADD INDEX idx_umrah_company_status (company_id,status);
ALTER TABLE umrah_programs ADD CONSTRAINT fk_umrah_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL;
