<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service;
#[Capability(name: 'send_overdue_notices', description: 'Creates one notice for each loan out past its due date that has none yet; returns how many it created.', scope: 'loans:manage', level: 2, mcp: false)]
class SendOverdueNotices extends Service
{
    public function handle(array $input, Context $context)
    {
        $overdue = Loan::query()->arrays()->whereNull('returned_at')->where('due_at', '<', date('Y-m-d H:i:s'))->get();
        $noticed = $overdue ? Notice::query()->arrays()->whereIn('loan_id', array_column($overdue, 'id'))->pluck('loan_id') : array();
        $created = 0;
        foreach ($overdue as $loan) {
            if (in_array($loan['id'], $noticed)) continue;
            Notice::query()->insert(array('user_id' => $loan['user_id'], 'loan_id' => $loan['id'], 'created_at' => date('Y-m-d H:i:s')));
            $created++;
        }
        return array('created' => $created);
    }
}
