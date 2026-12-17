#!/bin/sh
# the reference answer's database: the users table, the Bookshelf tables and their seed, the person of the spec
php caligrafer.php sql application/models/Auth/create_db.sql && php caligrafer.php sql application/models/Bookshelf/create_db.sql && php application/models/Bookshelf/seed_user.php
