CREATE TABLE IF NOT EXISTS authors (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(200) NOT NULL, PRIMARY KEY (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
CREATE TABLE IF NOT EXISTS books (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT, title VARCHAR(200) NOT NULL, published_year INT NOT NULL,
    summary TEXT NULL, author_id INT UNSIGNED NOT NULL, PRIMARY KEY (id),
    CONSTRAINT fk_books_author FOREIGN KEY (author_id) REFERENCES authors (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
INSERT IGNORE INTO authors (id, name) VALUES (1, 'Jane Austen'), (2, 'George Orwell'), (3, 'Toni Morrison');
INSERT IGNORE INTO books (id, title, published_year, author_id) VALUES (1, 'Pride and Prejudice', 1813, 1), (2, 'Emma', 1815, 1),
 (3, 'Nineteen Eighty-Four', 1949, 2), (4, 'Animal Farm', 1945, 2), (5, 'Beloved', 1987, 3);
