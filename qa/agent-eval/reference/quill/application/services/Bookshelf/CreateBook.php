<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service;
#[Capability(name: 'create_book', description: 'Adds a book to the catalog and returns it with its author.', scope: 'books:write')]
class CreateBook extends Service
{
    public $rules = array('title' => 'required|max_len,200', 'published_year' => 'required|integer|min_numeric,1450|max_numeric,current_year',
        'summary' => 'max_len,5000', 'author_id' => 'required|integer|exists,authors.id');
    public $filters = array('title' => 'trim', 'summary' => 'trim');
    public function handle(array $input, Context $context)
    {
        $id = Book::query()->insert(array('title' => $input['title'], 'published_year' => $input['published_year'],
            'summary' => $input['summary'] ?? null, 'author_id' => $input['author_id']));
        return Book::with('author')->arrays()->find($id);
    }
}
