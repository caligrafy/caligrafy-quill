<?php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Query; use Caligrafy\Service;
#[Capability(name: 'search_books', description: 'Finds books by words of their title or their author\'s name (q), A to Z, 10 to a page (page), with their author and whether they are available.', scope: 'books:read', readOnly: true, public: true)]
class SearchBooks extends Service
{
    public $rules = array('q' => 'max_len,200', 'page' => 'integer|min_numeric,1');
    public $filters = array('q' => 'trim');
    public function handle(array $input, Context $context)
    {
        $q = $input['q'] ?? '';
        $books = Book::with('author')->arrays()->orderBy('title');
        if ($q !== '') {
            $authors = Author::query()->arrays()->search(array('name'), $q)->pluck('id');
            $books->where(function (Query $w) use ($q, $authors) {
                $w->search(array('title'), $q)->orWhere(function (Query $a) use ($authors) { $a->whereIn('author_id', $authors); });
            });
        }
        $page = $books->paginate(10, (int) ($input['page'] ?? 1));
        $page['data'] = Book::present($page['data']);
        return $page;
    }
}
