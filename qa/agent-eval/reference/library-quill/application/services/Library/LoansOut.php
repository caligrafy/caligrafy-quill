<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Database; use Caligrafy\Service;
#[Capability(name: 'loans_out', description: 'Every loan out, with the book\'s title, the member\'s email and the dates: the librarian\'s list.', scope: 'loans:manage', level: 2, readOnly: true)]
class LoansOut extends Service
{
    public function handle(array $input, Context $context)
    {
        $loans = Loan::with('book')->arrays()->whereNull('returned_at')->orderBy('due_at')->get();
        $members = $loans ? Database::table('users')->whereIn('id', array_column($loans, 'user_id'))->pluck('username', 'id') : array();
        return array_map(function ($l) use ($members) {
            return array('id' => (int) $l['id'], 'book' => $l['book']['title'] ?? '', 'member' => $members[$l['user_id']] ?? '',
                'borrowed_at' => substr($l['borrowed_at'], 0, 10), 'due_at' => substr($l['due_at'], 0, 10));
        }, $loans);
    }
}
