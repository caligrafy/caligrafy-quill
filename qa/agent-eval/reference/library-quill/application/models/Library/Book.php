<?php
use Caligrafy\Model;
class Book extends Model
{
    public $id; public $title; public $published_year; public $author_id; public $cover;

    /** Book rows (with their author loaded) as the API and the pages show them: the author's name and whether the book is in */
    public static function present(array $rows)
    {
        $out = $rows ? Loan::query()->arrays()->whereIn('book_id', array_column($rows, 'id'))->whereNull('returned_at')->pluck('book_id') : array();
        return array_map(function ($b) use ($out) {
            return array('id' => (int) $b['id'], 'title' => $b['title'], 'published_year' => (int) $b['published_year'],
                'author' => $b['author']['name'] ?? null, 'available' => !in_array($b['id'], $out), 'cover' => $b['cover']);
        }, $rows);
    }
}
