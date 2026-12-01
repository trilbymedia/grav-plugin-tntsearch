<?php
namespace Grav\Plugin\TNTSearch;

class GravResultObject
{
    /** @var array */
    protected $items;
    /** @var int */
    protected $counter;

    /**
     * GravResultObject constructor.
     * @param array $items
     */
    public function __construct($items)
    {
        $this->counter = 0;
        $this->items   = $items;
    }

    /**
     * The next row, or false once every row has been read, as PDOStatement::fetch()
     * does. TNTIndexer reads until it gets a falsy row, so the read past the
     * last item must not raise an "Undefined array key" warning: Grav 2 turns
     * warnings into exceptions, which failed every page move with a 500.
     *
     * @param array $options
     * @return array|false
     */
    public function fetch($options)
    {
        return $this->items[$this->counter++] ?? false;
    }
}