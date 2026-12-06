-- Table d'exemple pour tester le template. À supprimer quand schema.sql existe.
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO items (title) VALUES ('Premier élément'), ('Deuxième élément');
