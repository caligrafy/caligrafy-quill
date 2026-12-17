<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service;
#[Capability(name: 'list_books', description: 'Lists every book with its id, title, year and author.', scope: 'books:read', readOnly: true, public: true)]
class ListBooks extends Service
{
    public function handle(array $input, Context $context)
    {
        return Book::with('author')->orderBy('id')->arrays()->get();
    }
}
