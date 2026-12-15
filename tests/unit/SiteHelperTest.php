<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class SiteHelperTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('site');
    }

    public function testNavigationTreeOrdersParentsAndChildrenBySortOrder(): void
    {
        $tree = navigation_tree([
            ['id' => 4, 'parent_id' => 2, 'sort_order' => 2],
            ['id' => 2, 'parent_id' => null, 'sort_order' => 2],
            ['id' => 3, 'parent_id' => 1, 'sort_order' => 3],
            ['id' => 1, 'parent_id' => null, 'sort_order' => 1],
            ['id' => 5, 'parent_id' => 1, 'sort_order' => 1],
            ['id' => 6, 'parent_id' => 99, 'sort_order' => 1],
        ]);

        $this->assertSame([1, 2], array_column($tree, 'id'));
        $this->assertSame([5, 3], array_column($tree[0]['children'], 'id'));
        $this->assertSame([4], array_column($tree[1]['children'], 'id'));
    }
}
