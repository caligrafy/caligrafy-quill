<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service; use Caligrafy\ServiceError;
#[Capability(name: 'return_loan', description: 'Gives a loan back (id): the librarian\'s work.', scope: 'loans:manage', level: 2)]
class ReturnLoan extends Service
{
    public $rules = array('id' => 'required|integer');
    public function handle(array $input, Context $context)
    {
        $loan = Loan::query()->arrays()->find($input['id']);
        if (!$loan) throw ServiceError::notFound("There is no loan #{$input['id']}");
        if ($loan['returned_at'] !== null) throw ServiceError::conflict('This loan was already given back');
        Loan::where('id', $loan['id'])->update(array('returned_at' => date('Y-m-d H:i:s')));
        return array('id' => (int) $loan['id'], 'book_id' => (int) $loan['book_id'], 'returned' => true);
    }
}
