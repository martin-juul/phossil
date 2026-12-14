<?php

/**
 * This file is part of the phossil/phossil package.
 *
 * (c) sji <sji@sj-i.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Phossil\Inspector\Output\TraceFormatter\Templated;

use Mockery;
use Noodlehaus\Config;
use Phossil\BaseTestCase;

class TemplatePathResolverTest extends BaseTestCase
{
    public function testResolve(): void
    {
        $config = Mockery::mock(Config::class);
        $config->expects()->get('paths.templates')->andReturns('test_path');
        $resolver = new TemplatePathResolver($config);
        $this->assertSame('test_path/test.php', $resolver->resolve('test'));
    }
}
