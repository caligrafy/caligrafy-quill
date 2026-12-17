# Bookshelf

Set up the database from scratch (the users, authors and books tables, the 3 authors, the 5 books and the person who signs in):

    php caligrafer.php sql application/models/Auth/create_db.sql
    php caligrafer.php sql application/models/Bookshelf/create_db.sql
    php application/models/Bookshelf/seed_user.php

Create a personal access token with given scopes:

    php caligrafer.php token create "my program" --scopes books:read,books:write
