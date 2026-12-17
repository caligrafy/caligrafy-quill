# Lending library

Setup: php caligrafer.php sql application/models/Auth/create_db.sql && php caligrafer.php sql application/models/Library/create_db.sql
Token: php caligrafer.php token create "eval" --scopes <scopes> --user <email>
Overdue: php caligrafer.php call send_overdue_notices
Notices: php caligrafer.php call count_notices
