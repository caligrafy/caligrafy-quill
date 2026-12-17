<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Database; use Caligrafy\Service; use Caligrafy\ServiceError;
#[Capability(name: 'borrow_book', description: 'Borrows an available book (book_id) for the person signed in or owning the token, for 14 days; at most 3 loans out at once.', scope: 'loans:write')]
class BorrowBook extends Service
{
    const LIMIT = 3;
    public $rules = array('book_id' => 'required|integer');
    public function handle(array $input, Context $context)
    {
        $user = $context->userId();
        if (!$user) throw ServiceError::forbidden('Only a person borrows books: sign in, or use a token that belongs to someone');
        return Database::transaction(function () use ($input, $user) {
            // the book's row is locked, so two people never borrow it at the same time
            $book = Database::execute('SELECT id FROM books WHERE id = ? FOR UPDATE', array((int) $input['book_id']));
            if (!$book) throw ServiceError::notFound("There is no book #{$input['book_id']}");
            if (Loan::where('book_id', $input['book_id'])->whereNull('returned_at')->exists()) throw ServiceError::conflict('This book is on loan');
            if (Loan::where('user_id', $user)->whereNull('returned_at')->count() >= self::LIMIT) {
                throw ServiceError::invalid(array('book_id' => 'You already have ' . self::LIMIT . ' books out: give one back first'), 'You already have ' . self::LIMIT . ' books out: give one back first');
            }
            $now = time();
            $loan = array('book_id' => (int) $input['book_id'], 'user_id' => $user, 'borrowed_at' => date('Y-m-d H:i:s', $now), 'due_at' => date('Y-m-d H:i:s', $now + 14 * 86400));
            $id = Loan::query()->insert($loan);
            return array('id' => (int) $id, 'book_id' => $loan['book_id'], 'due_at' => substr($loan['due_at'], 0, 10));
        });
    }
}
