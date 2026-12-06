<?php
/**
 * LIMIT/OFFSET pagination maths for list pages.
 *
 *   $pager = new Paginator($model->count($filters), perPage: 12, page: (int) ($_GET['page'] ?? 1));
 *   $rows = $model->search($filters, $pager->perPage, $pager->offset());
 */
class Paginator
{
    public readonly int $page;
    public readonly int $pages;

    public function __construct(public readonly int $total, public readonly int $perPage = 12, int $page = 1)
    {
        $this->pages = max(1, (int) ceil($total / max(1, $perPage)));
        $this->page = min(max(1, $page), $this->pages);
    }

    public static function fromRequest(int $total, int $perPage): self
    {
        return new self($total, $perPage, (int) Request::query('page', '1'));
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function firstItem(): int
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    public function lastItem(): int
    {
        return min($this->total, $this->offset() + $this->perPage);
    }

    /** Page numbers to show, with null for a gap: [1, null, 4, 5, 6, null, 12]. */
    public function window(int $around = 1): array
    {
        $pages = [];
        foreach (range(1, $this->pages) as $p) {
            if ($p === 1 || $p === $this->pages || abs($p - $this->page) <= $around) {
                $pages[] = $p;
            } elseif (end($pages) !== null) {
                $pages[] = null;
            }
        }
        return $pages;
    }
}
