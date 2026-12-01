BEGIN;
CREATE TABLE IF NOT EXISTS app_sessions (
    id_hash char(64) PRIMARY KEY,
    payload text NOT NULL,
    expires_at bigint NOT NULL
);
CREATE INDEX IF NOT EXISTS app_sessions_expiry_idx ON app_sessions(expires_at);
ALTER TABLE app_sessions ENABLE ROW LEVEL SECURITY;
COMMIT;
