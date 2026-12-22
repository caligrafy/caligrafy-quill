<?php

use Caligrafy\Database;
use Caligrafy\DataList;
use Caligrafy\Query;
use PHPUnit\Framework\TestCase;

/**
 * DataList (2.40.0): a list of records with a search, quick filters with their counts and pages, from rows in hand and
 * from a query (run for real on an in-memory SQLite)
 */
final class DataListTest extends TestCase
{
    private function people($n)
    {
        $rows = array();
        for ($i = 1; $i <= $n; $i++) {
            $rows[] = array('id' => $i, 'email' => "person$i@" . ($i % 3 ? 'north.test' : 'south.test'), 'admin' => $i % 10 === 0, 'blocked' => $i % 7 === 0);
        }
        return $rows;
    }

    private function options(array $more = array())
    {
        return array_merge(array('search' => array('email'), 'noun' => array('account', 'accounts'), 'filters' => array(
            'admins' => array('Administrators', function ($r) { return $r['admin']; }),
            'blocked' => array('Blocked', function ($r) { return $r['blocked']; }),
        )), $more);
    }

    public function testUpTo20RecordsShowAllWithoutTools(): void
    {
        $list = DataList::of($this->people(20), array('q' => 'south', 'show' => 'blocked', 'page' => 3), $this->options());
        $this->assertCount(20, $list['rows']);
        $this->assertFalse($list['browse']);
        $this->assertFalse($list['filtering']);
        $this->assertFalse($list['searching']);
        $this->assertSame('', $list['q']);
        $this->assertSame('all', $list['filter']);
        $this->assertSame(array(), $list['filters']);
        $this->assertSame(1, $list['pages']);
    }

    public function testQuickFiltersCanShowAlwaysWhileTheSearchAndPagesWait(): void
    {
        $list = DataList::of($this->people(14), array('show' => 'blocked', 'q' => 'south'), $this->options(array('always' => true)));
        $this->assertTrue($list['filtering']);
        $this->assertFalse($list['searching']);
        $this->assertSame('blocked', $list['filter']);
        $this->assertSame(array(7, 14), array_column($list['rows'], 'id'));
        $this->assertSame(array('admins' => 1, 'blocked' => 2), array_column($list['filters'], 'count', 'key'));
    }

    public function testPast20TheSearchKeepsEveryWordAndTheCountsFollowIt(): void
    {
        $list = DataList::of($this->people(45), array('q' => '  SOUTH   person2 '), $this->options());
        $this->assertTrue($list['browse']);
        $this->assertSame('SOUTH person2', $list['q']);
        $this->assertSame(array(21, 24, 27), array_column($list['rows'], 'id'));
        $this->assertSame(3, $list['found']);
        $this->assertSame(array('admins' => 0, 'blocked' => 1), array_column($list['filters'], 'count', 'key'));
    }

    public function testAFilterAndPagesOf20(): void
    {
        $list = DataList::of($this->people(45), array('page' => '3'), $this->options());
        $this->assertSame(3, $list['pages']);
        $this->assertSame(3, $list['page']);
        $this->assertSame(array(41, 42, 43, 44, 45), array_column($list['rows'], 'id'));
        $list = DataList::of($this->people(45), array('show' => 'blocked', 'page' => '9'), $this->options());
        $this->assertSame(array(7, 14, 21, 28, 35, 42), array_column($list['rows'], 'id'));
        $this->assertSame(1, $list['page'], 'a page past the last is the last');
        $this->assertSame(6, $list['matches']);
    }

    public function testAnOddAddressShowsTheFirstPageOfEveryRecord(): void
    {
        $list = DataList::of($this->people(45), array('show' => array('x'), 'q' => array('y'), 'page' => 'abc'), $this->options());
        $this->assertSame('all', $list['filter']);
        $this->assertSame('', $list['q']);
        $this->assertSame(1, $list['page']);
        $list = DataList::of($this->people(45), array('show' => 'unknown'), $this->options(array('default' => 'admins')));
        $this->assertSame('admins', $list['filter'], 'an unknown filter is the default one');
    }

    public function testGroupsAreTheValuesFoundTheFullestFirst(): void
    {
        $group = function ($r) { return array('key' => substr($r['email'], strpos($r['email'], '@') + 1), 'label' => ucfirst(strtok(substr($r['email'], strpos($r['email'], '@') + 1), '.'))); };
        $list = DataList::of($this->people(30), array(), array('search' => array('email'), 'group' => $group));
        $this->assertSame(array(array('key' => 'north.test', 'label' => 'North', 'count' => 20), array('key' => 'south.test', 'label' => 'South', 'count' => 10)), $list['filters']);
        // a group the search leaves empty stays while it is the one chosen, with 0, so it can be left
        $list = DataList::of($this->people(30), array('q' => 'person1@', 'show' => 'south.test'), array('search' => array('email'), 'group' => $group));
        $this->assertSame(array(), $list['rows']);
        $this->assertSame(array('north.test' => 1, 'south.test' => 0), array_column($list['filters'], 'count', 'key'));
    }

    public function testTheLinksKeepTheSearchAndTheFilterAndLeaveTheDefaults(): void
    {
        $list = DataList::of($this->people(45), array('q' => 'south', 'show' => 'blocked', 'page' => 2), $this->options());
        $this->assertSame('/admin/users?q=south&show=blocked&page=2', DataList::link($list, '/admin/users', array('page' => 2)));
        $this->assertSame('/admin/users?q=south', DataList::link($list, '/admin/users', array('show' => 'all')));
        $this->assertSame('/admin/users?show=blocked', DataList::link($list, '/admin/users', array('q' => '')));
        $this->assertSame('/x?a=1&q=south&show=blocked', DataList::link($list, '/x?a=1'));
        $this->assertSame('1 account', DataList::count($list, 1));
        $this->assertSame('6 accounts', DataList::count($list, 6));
    }

    public function testAQuerySearchesFiltersAndPagesInTheDatabase(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE books (id INTEGER PRIMARY KEY, title TEXT, shelf INTEGER, read_at TEXT)');
        for ($i = 1; $i <= 50; $i++) {
            $pdo->exec("INSERT INTO books VALUES ($i, 'Book $i " . ($i % 2 ? 'about PHP' : 'about SQL') . "', " . ($i <= 45 ? 1 : 2) . ", " . ($i % 5 ? 'NULL' : "'2026-12-01'") . ")");
        }
        Query::watch(false);
        Database::useConnection($pdo);
        try {
            $options = array('search' => array('title'), 'noun' => array('book', 'books'), 'filters' => array(
                'read' => array('Read', function ($q) { $q->whereNotNull('read_at'); }),
                'unread' => array('Not read', function ($q) { $q->whereNull('read_at'); }),
            ));
            $list = DataList::of(Database::table('books')->where('shelf', 1)->orderBy('id'), array('q' => 'php book', 'show' => 'read', 'page' => 2), $options);
            $this->assertSame(45, $list['total']);
            $this->assertSame(23, $list['found']);
            $this->assertSame(array('read' => 5, 'unread' => 18), array_column($list['filters'], 'count', 'key'));
            $this->assertSame(1, $list['page'], 'one page of read books about PHP');
            $this->assertSame(array(5, 15, 25, 35, 45), array_map('intval', array_column($list['rows'], 'id')));
            $list = DataList::of(Database::table('books')->where('shelf', 1)->orderBy('id'), array('page' => 3), $options);
            $this->assertSame(array(41, 42, 43, 44, 45), array_map('intval', array_column($list['rows'], 'id')));
            // up to 20: every record, no tools
            $list = DataList::of(Database::table('books')->where('shelf', 2), array('q' => 'php'), $options);
            $this->assertFalse($list['browse']);
            $this->assertCount(5, $list['rows']);
        } finally {
            Database::useConnection(null);
            Query::watch(null);
        }
    }
}
