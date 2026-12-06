-- Schéma SQLite (tâche J1-11S)
-- Import : sqlite3 storage/database.sqlite < sql/schema.sql
-- Conventions : énumérations en TEXT + CHECK, dates en TEXT ('YYYY-MM-DD' ou 'YYYY-MM-DD HH:MM:SS'),
--               montants en centimes (INTEGER).
-- Les clés étrangères ne sont actives que si chaque connexion exécute PRAGMA foreign_keys = ON.

PRAGMA foreign_keys = ON;

CREATE TABLE users (
  id                INTEGER PRIMARY KEY AUTOINCREMENT,
  name              TEXT NOT NULL,
  email             TEXT NOT NULL UNIQUE COLLATE NOCASE,
  password_hash     TEXT NOT NULL,
  role              TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user','admin')),
  email_verified_at TEXT NULL,
  per_page          INTEGER NOT NULL DEFAULT 10 CHECK (per_page > 0),
  failed_attempts   INTEGER NOT NULL DEFAULT 0,
  locked_until      TEXT NULL,
  created_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE expenses (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id      INTEGER NOT NULL REFERENCES users(id),  -- payeur
  title        TEXT NOT NULL,
  amount_cents INTEGER NOT NULL CHECK (amount_cents > 0),
  category     TEXT NOT NULL DEFAULT 'courses' CHECK (category IN ('courses','loyer','factures','autre')),
  status       TEXT NOT NULL DEFAULT 'a_verifier' CHECK (status IN ('a_verifier','validee','contestee')),
  spent_on     TEXT NOT NULL,                          -- YYYY-MM-DD
  note         TEXT NULL,
  created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TEXT NULL,
  deleted_at   TEXT NULL
);
CREATE INDEX idx_expenses_spent_on   ON expenses(spent_on);
CREATE INDEX idx_expenses_user_id    ON expenses(user_id);
CREATE INDEX idx_expenses_deleted_at ON expenses(deleted_at);

CREATE TABLE comments (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  expense_id INTEGER NOT NULL REFERENCES expenses(id) ON DELETE CASCADE,
  user_id    INTEGER NOT NULL REFERENCES users(id),
  body       TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_comments_expense_id ON comments(expense_id);
CREATE INDEX idx_comments_user_id    ON comments(user_id);

CREATE TABLE expense_history (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  expense_id INTEGER NOT NULL REFERENCES expenses(id) ON DELETE CASCADE,
  user_id    INTEGER NOT NULL REFERENCES users(id),
  action     TEXT NOT NULL,
  details    TEXT NULL,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_history_expense_id ON expense_history(expense_id);
CREATE INDEX idx_history_user_id    ON expense_history(user_id);

CREATE TABLE tokens (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  type       TEXT NOT NULL CHECK (type IN ('reset','verify')),
  token_hash TEXT NOT NULL UNIQUE,                     -- SHA-256 en hexadécimal (64 caractères)
  new_email  TEXT NULL,
  expires_at TEXT NOT NULL,
  used_at    TEXT NULL
);
CREATE INDEX idx_tokens_user_id ON tokens(user_id);

-- Aucune clé étrangère : la trace survit à la suppression des dépenses (et des utilisateurs)
CREATE TABLE journal (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id    INTEGER NOT NULL,
  action     TEXT NOT NULL,
  target     TEXT NULL,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_journal_user_id    ON journal(user_id);
CREATE INDEX idx_journal_created_at ON journal(created_at);