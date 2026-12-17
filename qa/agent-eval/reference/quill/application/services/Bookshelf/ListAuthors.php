<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service;
#[Capability(name: 'list_authors', description: 'Lists the authors with their id and name.', scope: 'books:read', readOnly: true, public: true)]
class ListAuthors extends Service
{
    public function handle(array $input, Context $context)
    {
        return Author::query()->orderBy('name')->arrays()->get();
    }
}
