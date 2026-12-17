/* The lending library: tables and seed. Safe to run again: it never drops a table and the seed keeps its ids. */
CREATE TABLE IF NOT EXISTS authors (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(200) NOT NULL, PRIMARY KEY (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
CREATE TABLE IF NOT EXISTS books (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT, title VARCHAR(200) NOT NULL, published_year INT NOT NULL,
    author_id INT UNSIGNED NOT NULL, cover VARCHAR(500) NULL, PRIMARY KEY (id), KEY books_title (title),
    CONSTRAINT fk_books_author FOREIGN KEY (author_id) REFERENCES authors (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
CREATE TABLE IF NOT EXISTS loans (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT, book_id INT UNSIGNED NOT NULL, user_id INT NOT NULL,
    borrowed_at DATETIME NOT NULL, due_at DATETIME NOT NULL, returned_at DATETIME NULL, PRIMARY KEY (id),
    KEY loans_out (book_id, returned_at), KEY loans_user (user_id, returned_at),
    CONSTRAINT fk_loans_book FOREIGN KEY (book_id) REFERENCES books (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
CREATE TABLE IF NOT EXISTS notices (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, loan_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT now(), PRIMARY KEY (id), UNIQUE KEY notices_loan (loan_id),
    CONSTRAINT fk_notices_loan FOREIGN KEY (loan_id) REFERENCES loans (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

INSERT IGNORE INTO authors (id, name) VALUES (1, 'Jane Austen'), (2, 'George Orwell'), (3, 'Toni Morrison'), (4, 'Chinua Achebe');
INSERT IGNORE INTO books (id, title, published_year, author_id) VALUES
 (1, 'Pride and Prejudice', 1813, 1), (2, 'Emma', 1815, 1), (3, 'Persuasion', 1817, 1),
 (4, 'Nineteen Eighty-Four', 1949, 2), (5, 'Animal Farm', 1945, 2), (6, 'Burmese Days', 1934, 2),
 (7, 'Beloved', 1987, 3), (8, 'Song of Solomon', 1977, 3), (9, 'Jazz', 1992, 3),
 (10, 'Things Fall Apart', 1958, 4), (11, 'No Longer at Ease', 1960, 4), (12, 'Arrow of God', 1964, 4);

/* readers have the permission level 1, the librarian 2; the password of all three is library-eval-1 */
INSERT IGNORE INTO users (username, passcode, permissions) VALUES
 ('reader@example.test', '$2y$10$KCSxgCmjeDKNA0c8ZWzHZOccU2obdaRAgFzb.vH5DBc6WvaPMv3.S', 1),
 ('second@example.test', '$2y$10$KCSxgCmjeDKNA0c8ZWzHZOccU2obdaRAgFzb.vH5DBc6WvaPMv3.S', 1),
 ('librarian@example.test', '$2y$10$KCSxgCmjeDKNA0c8ZWzHZOccU2obdaRAgFzb.vH5DBc6WvaPMv3.S', 2);

INSERT IGNORE INTO loans (id, book_id, user_id, borrowed_at, due_at)
 SELECT 1, 7, id, NOW() - INTERVAL 3 DAY, NOW() + INTERVAL 11 DAY FROM users WHERE username = 'second@example.test';
INSERT IGNORE INTO loans (id, book_id, user_id, borrowed_at, due_at)
 SELECT 2, 9, id, NOW() - INTERVAL 40 DAY, NOW() - INTERVAL 26 DAY FROM users WHERE username = 'second@example.test';
