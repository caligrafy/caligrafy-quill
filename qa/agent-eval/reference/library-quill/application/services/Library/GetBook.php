<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service; use Caligrafy\ServiceError;
#[Capability(name: 'get_book', description: 'Returns one book by its id, with its author and whether it is available.', scope: 'books:read', readOnly: true, public: true)]
class GetBook extends Service
{
    public $rules = array('id' => 'required|integer');
    public function handle(array $input, Context $context)
    {
        $book = Book::with('author')->arrays()->find($input['id']);
        if (!$book) throw ServiceError::notFound("There is no book #{$input['id']}");
        return Book::present(array($book))[0];
    }
}
