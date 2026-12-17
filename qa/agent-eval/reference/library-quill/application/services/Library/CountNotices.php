<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service;
#[Capability(name: 'count_notices', description: 'The number of overdue notices.', scope: 'loans:manage', level: 2, readOnly: true, mcp: false)]
class CountNotices extends Service
{
    public function handle(array $input, Context $context)
    {
        return Notice::count();
    }
}
