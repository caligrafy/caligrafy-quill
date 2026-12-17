<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service; use Caligrafy\ServiceError;
#[Capability(name: 'create_book', description: 'Adds a book (title, published_year, author_id, an optional PNG or JPEG cover of at most 2 MB) and returns it.', scope: 'books:write', level: 2)]
class CreateBook extends Service
{
    public $rules = array('title' => 'required|max_len,200', 'published_year' => 'required|integer|min_numeric,1450',
        'author_id' => 'required|integer|exists,authors.id', 'cover' => 'file|extension,png;jpg;jpeg|max_size,2mb');
    public $filters = array('title' => 'trim');
    public function handle(array $input, Context $context)
    {
        if ((int) $input['published_year'] > (int) date('Y')) {
            throw ServiceError::invalid(array('published_year' => 'The year cannot be after ' . date('Y')));
        }
        $id = Book::query()->insert(array('title' => $input['title'], 'published_year' => (int) $input['published_year'],
            'author_id' => (int) $input['author_id'], 'cover' => ($input['cover'] ?? '') ?: null));
        return Book::present(array(Book::with('author')->arrays()->find($id)))[0];
    }
}
