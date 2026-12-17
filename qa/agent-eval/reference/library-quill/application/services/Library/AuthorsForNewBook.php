<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service;
#[Capability(name: 'authors_for_new_book', description: 'The authors a new book can have: the librarian\'s form.', scope: 'books:write', level: 2, readOnly: true, mcp: false)]
class AuthorsForNewBook extends Service
{
    public function handle(array $input, Context $context)
    {
        return Author::query()->arrays()->orderBy('name')->get();
    }
}
