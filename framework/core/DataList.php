<?php
/**
 * DataList.php
 * A list of records with a search, quick filters with their counts and pages, for any page that lists records
 * @copyright 2026
 *
*/

namespace Caligrafy;

/**
 * Class DataList (2.40.0)
 * The records of a page (rows already in hand, or a query of the query builder) become what the page shows: up to
 * `from` records (20), all of them; past it, a search that keeps the records holding every word typed, quick filters
 * with the number each one holds among what the search found, and pages of `per_page` (20). The view shows it with
 * the mixin of application/views/default/modules/datalist.pug (+datalist($list, $address)), which public/js/datalist.js
 * makes follow the typing.
 *
 *   $list = DataList::of($rows, $input, array(
 *       'search' => array('email'),                                   // the fields the search reads (or a function of a row)
 *       'filters' => array(
 *           'admins' => array('Administrators', function ($row) { return !empty($row['admin']); }),
 *           'blocked' => array('Blocked', function ($row) { return !empty($row['blocked']); }),
 *       ),
 *       'noun' => array('account', 'accounts'),
 *   ));
 *
 * With a query, the search is LIKE on columns and a filter is a function that adds its conditions:
 *   DataList::of(Book::where('shelf', 3)->latest(), $input, array('search' => array('title', 'author'),
 *       'filters' => array('read' => array('Read', function ($query) { $query->whereNotNull('read_at'); }))));
 *
 * Options:
 *   search      fields of a row (or columns of a query), or function ($row) returning its text; none: no search field
 *   filters     key => [label, function]: rows where the function is true (a query: the conditions it adds)
 *   group       instead of filters, rows only: function ($row) returning ['key' => ..., 'label' => ...] (or null): one
 *               filter per value found, the fullest first, and only those the search finds (Explore's categories)
 *   all         the label of the filter that shows every record ('All'), always first
 *   default     the filter shown without one in the address ('all')
 *   always      true: the quick filters show even with 20 records or fewer (the search and the pages still wait)
 *   from        how many records show without any tool (20)
 *   per_page    records a page (20)
 *   param       the name of the filter in the address ('show'); the search is q, the page is page
 *   noun        [one, many] for the sentences of the page ('record', 'records')
 *
 * The input is read leniently: an odd address shows the first page of every record rather than an error.
 */
class DataList
{
    const FROM = 20;
    const PER_PAGE = 20;

    /**
     * The list of a page: $source is an array of rows (arrays or objects) or a Query; $input holds q, the filter
     * (param) and page. Returns rows (this page), browse (past `from`: the search and the pages show), filtering (the
     * quick filters show), total, found (after the search), matches (after the filter), q, filter, filters (key, label,
     * count), page, pages, per_page, param, noun, all
     */
    public static function of($source, array $input = array(), array $options = array())
    {
        $o = array_merge(array('search' => array(), 'filters' => array(), 'group' => null, 'all' => 'All', 'default' => 'all',
            'always' => false, 'from' => self::FROM, 'per_page' => self::PER_PAGE, 'param' => 'show', 'noun' => array('record', 'records')), $options);
        $o['from'] = max(0, (int) $o['from']);
        $o['per_page'] = max(1, (int) $o['per_page']);
        if ($source instanceof Query) {
            return self::ofQuery($source, $input, $o);
        }
        if (!is_array($source)) {
            throw new \InvalidArgumentException('DataList::of() takes an array of rows or a query');
        }
        return self::ofRows(array_values($source), $input, $o);
    }

    /**
     * The address of $list with $change applied (q, the filter, page): what each filter, page and Clear the search
     * lead to. The first page, the default filter and an empty search leave the address.
     */
    public static function link(array $list, $address, array $change = array())
    {
        $param = $list['param'] ?? 'show';
        $values = array_merge(array('q' => $list['q'] ?? '', $param => $list['filter'] ?? '', 'page' => 1), $change);
        $kept = array();
        foreach ($values as $key => $value) {
            if ($key === 'page' ? (int) $value > 1 : ((string) $value !== '' && !($key === $param && (string) $value === (string) ($list['default'] ?? 'all')))) {
                $kept[$key] = $value;
            }
        }
        $address = (string) $address;
        return $address . ($kept ? (strpos($address, '?') === false ? '?' : '&') . http_build_query($kept) : '');
    }

    /**
     * "1 account" or "12 accounts", with the noun of the list
     */
    public static function count(array $list, $n)
    {
        $noun = (array) ($list['noun'] ?? array('record', 'records'));
        return $n . ' ' . ((int) $n === 1 ? ($noun[0] ?? 'record') : ($noun[1] ?? ($noun[0] ?? 'record') . 's'));
    }

    // the words of the search: trimmed, one space between them, 100 characters at most
    private static function words(array $input, &$q)
    {
        $q = trim(preg_replace('/\s+/u', ' ', mb_substr(is_string($input['q'] ?? null) ? $input['q'] : '', 0, 100)));
        return $q === '' ? array() : explode(' ', $q);
    }

    private static function page(array $input, $pages)
    {
        $page = is_scalar($input['page'] ?? null) ? filter_var($input['page'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) : false;
        return min($pages, $page === false ? 1 : $page);
    }

    private static function result(array $o, array $fields)
    {
        return array_merge(array('param' => $o['param'], 'noun' => $o['noun'], 'all' => $o['all'], 'default' => $o['default'],
            'per_page' => $o['per_page']), $fields);
    }

    // a row's value, from an array or an object
    private static function field($row, $name)
    {
        if (is_array($row)) return $row[$name] ?? null;
        return is_object($row) && isset($row->$name) ? $row->$name : null;
    }

    private static function ofRows(array $rows, array $input, array $o)
    {
        $total = count($rows);
        $browse = $total > $o['from'];
        $filtering = $browse || ($o['always'] && ($o['filters'] || $o['group']));
        $words = $browse ? self::words($input, $q) : array();
        if (!$browse) $q = '';

        // the search: every word somewhere in the fields read
        $text = is_callable($o['search']) ? $o['search'] : function ($row) use ($o) {
            $parts = array();
            foreach ((array) $o['search'] as $name) {
                $value = self::field($row, $name);
                if (is_scalar($value)) $parts[] = (string) $value;
            }
            return implode(' ', $parts);
        };
        $found = !$words ? $rows : array_values(array_filter($rows, function ($row) use ($words, $text) {
            $haystack = (string) $text($row);
            foreach ($words as $word) {
                if (mb_stripos($haystack, $word) === false) return false;
            }
            return true;
        }));

        // the filters and their counts among what the search found
        $filters = array();
        $tests = array();
        if ($o['group']) {
            $all = array();
            foreach ($rows as $row) {
                $g = call_user_func($o['group'], $row);
                if (is_array($g) && isset($g['key'])) $all[(string) $g['key']] = (string) ($g['label'] ?? $g['key']);
            }
            foreach ($found as $row) {
                $g = call_user_func($o['group'], $row);
                if (!is_array($g) || !isset($g['key'])) continue;
                $key = (string) $g['key'];
                $filters[$key] = $filters[$key] ?? array('key' => $key, 'label' => $all[$key], 'count' => 0);
                $filters[$key]['count']++;
            }
            usort($filters, function ($a, $b) { return $b['count'] <=> $a['count'] ?: strcmp($a['label'], $b['label']); });
            $group = $o['group'];
            foreach ($all as $key => $label) {
                $tests[$key] = function ($row) use ($group, $key) { $g = call_user_func($group, $row); return is_array($g) && (string) ($g['key'] ?? '') === $key; };
            }
        } else {
            foreach ((array) $o['filters'] as $key => $filter) {
                $filter = array_values((array) $filter);
                $tests[(string) $key] = $filter[1] ?? function () { return true; };
                $filters[] = array('key' => (string) $key, 'label' => (string) ($filter[0] ?? $key), 'count' => count(array_filter($found, $tests[(string) $key])));
            }
        }
        $filter = is_string($input[$o['param']] ?? null) ? $input[$o['param']] : '';
        if (!$filtering || ($filter !== 'all' && !isset($tests[$filter]))) $filter = $filtering && isset($tests[$o['default']]) ? $o['default'] : 'all';
        // a group the search leaves empty stays in the bar while it is the one chosen (with 0), so it can be left
        if ($o['group'] && $filter !== 'all' && !in_array($filter, array_column($filters, 'key'), true)) {
            $filters[] = array('key' => $filter, 'label' => $all[$filter], 'count' => 0);
        }
        $chosen = $filter === 'all' ? $found : array_values(array_filter($found, $tests[$filter]));

        $pages = $browse ? max(1, (int) ceil(count($chosen) / $o['per_page'])) : 1;
        $page = $browse ? self::page($input, $pages) : 1;
        return self::result($o, array('rows' => $browse ? array_slice($chosen, ($page - 1) * $o['per_page'], $o['per_page']) : $chosen,
            'browse' => $browse, 'filtering' => $filtering, 'searching' => $browse && ($o['search'] !== array() && $o['search'] !== null),
            'total' => $total, 'found' => count($found), 'matches' => count($chosen), 'q' => $q, 'filter' => $filter,
            'filters' => $filtering ? $filters : array(), 'page' => $page, 'pages' => $pages));
    }

    private static function ofQuery(Query $query, array $input, array $o)
    {
        if ($o['group']) {
            throw new \InvalidArgumentException('DataList: group works on rows; with a query, name the filters');
        }
        if (is_callable($o['search'])) {
            throw new \InvalidArgumentException('DataList: with a query, search names the columns');
        }
        $total = $query->count();
        $browse = $total > $o['from'];
        $filtering = $browse || ($o['always'] && $o['filters']);
        $words = $browse ? self::words($input, $q) : array();
        if (!$browse) $q = '';

        $found = clone $query;
        foreach ($words as $word) {
            if ($o['search']) $found->search((array) $o['search'], $word);
        }
        $narrow = function ($key) use ($found, $o) {
            $q = clone $found;
            $filter = array_values((array) $o['filters'][$key]);
            if (isset($filter[1])) {
                $q->where(function ($group) use ($filter) { call_user_func($filter[1], $group); });
            }
            return $q;
        };
        $filters = array();
        if ($filtering) {
            foreach ((array) $o['filters'] as $key => $filter) {
                $filters[] = array('key' => (string) $key, 'label' => (string) (array_values((array) $filter)[0] ?? $key), 'count' => $narrow($key)->count());
            }
        }
        $filter = is_string($input[$o['param']] ?? null) ? $input[$o['param']] : '';
        if (!$filtering || ($filter !== 'all' && !isset($o['filters'][$filter]))) $filter = $filtering && isset($o['filters'][$o['default']]) ? $o['default'] : 'all';
        $chosen = $filter === 'all' ? $found : $narrow($filter);
        $foundCount = $words ? $found->count() : $total;

        if (!$browse) {
            $rows = $chosen->get();
            return self::result($o, array('rows' => $rows, 'browse' => false, 'filtering' => $filtering, 'searching' => false,
                'total' => $total, 'found' => $total, 'matches' => count($rows), 'q' => '', 'filter' => $filter,
                'filters' => $filters, 'page' => 1, 'pages' => 1));
        }
        $matches = $chosen === $found ? $foundCount : $chosen->count();
        $pages = max(1, (int) ceil($matches / $o['per_page']));
        $paged = $chosen->paginate($o['per_page'], self::page($input, $pages));
        return self::result($o, array('rows' => $paged['data'], 'browse' => true, 'filtering' => true, 'searching' => (bool) $o['search'],
            'total' => $total, 'found' => $foundCount, 'matches' => $matches, 'q' => $q, 'filter' => $filter,
            'filters' => $filters, 'page' => $paged['page'], 'pages' => $pages));
    }
}
