<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service;
#[Capability(name: 'my_loans', description: 'The loans out of the person signed in or owning the token, with the book\'s title and the due date.', scope: 'books:read', readOnly: true)]
class MyLoans extends Service
{
    public function handle(array $input, Context $context)
    {
        $loans = Loan::with('book')->arrays()->where('user_id', (int) $context->userId())->whereNull('returned_at')->orderBy('due_at')->get();
        return array_map(function ($l) {
            return array('id' => (int) $l['id'], 'book_id' => (int) $l['book_id'], 'title' => $l['book']['title'] ?? '', 'due_at' => substr($l['due_at'], 0, 10));
        }, $loans);
    }
}
