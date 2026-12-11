<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Config;
use App\Core\Container;
use App\Core\Session;
use App\Core\View;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ContainerViewHelpersTest extends TestCase
{
    private string $viewsDir;

    protected function setUp(): void
    {
        $this->viewsDir = sys_get_temp_dir() . '/hf_views_' . bin2hex(random_bytes(4));
        mkdir($this->viewsDir . '/layouts', 0777, true);
        file_put_contents($this->viewsDir . '/page.php', '<p><?= e($name) ?></p>');
        file_put_contents($this->viewsDir . '/layouts/main.php', '<main title="<?= e($title) ?>"><?= $content ?></main>');
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->viewsDir . '/layouts/*') ?: []);
        array_map('unlink', glob($this->viewsDir . '/*.php') ?: []);
        rmdir($this->viewsDir . '/layouts');
        rmdir($this->viewsDir);
        Config::set('app.clean_urls', true);
    }

    public function testContainerAutowiresConstructorDependencies(): void
    {
        $container = new Container();
        $container->singleton(View::class, fn (): View => new View($this->viewsDir));

        $object = $container->get(NeedsSessionAndView::class);

        self::assertInstanceOf(Session::class, $object->session);
        self::assertSame($container->get(View::class), $object->view, 'Singleton is shared');
    }

    public function testContainerBindCreatesNewInstanceEachTime(): void
    {
        $container = new Container();
        $container->bind(Session::class, static fn (): Session => new Session());

        self::assertNotSame($container->get(Session::class), $container->get(Session::class));
    }

    public function testContainerFailsClearlyForInterfacesWithoutBinding(): void
    {
        $this->expectException(RuntimeException::class);
        (new Container())->get(\Countable::class);
    }

    public function testViewRendersTemplateInsideLayoutAndEscapesOutput(): void
    {
        $html = (new View($this->viewsDir))->render('page', ['name' => '<script>x</script>', 'title' => 'A "quoted" title'], 'main');

        self::assertSame(
            '<main title="A &quot;quoted&quot; title"><p>&lt;script&gt;x&lt;/script&gt;</p></main>',
            $html
        );
    }

    public function testViewRejectsMissingTemplatesAndPathTraversal(): void
    {
        $view = new View($this->viewsDir);
        self::assertFalse($view->exists('missing'));

        $this->expectException(RuntimeException::class);
        $view->render('../secret');
    }

    public function testUrlHelperUsesBasePathAndCleanUrls(): void
    {
        self::assertSame('/HomeFix/', url('/'));
        self::assertSame('/HomeFix/customer/requests', url('customer/requests'));
        self::assertSame('/HomeFix/customer/requests?sort=price', url('/customer/requests', ['sort' => 'price']));
        self::assertSame('/HomeFix/css/style.css?v=' . filemtime(BASE_PATH . '/css/style.css'), asset('/css/style.css'));
        self::assertSame('/HomeFix/images/hero-technician.jpg', asset('images/hero-technician.jpg'), 'images are not versioned');
        self::assertSame('/HomeFix/js/missing.js', asset('js/missing.js'), 'no version for a missing file');
    }

    public function testUrlHelperFallsBackToQueryRouteWithoutRewrite(): void
    {
        Config::set('app.clean_urls', false);
        self::assertSame('/HomeFix/index.php?route=%2Fcustomer%2Frequests&sort=eta', url('/customer/requests', ['sort' => 'eta']));
    }

    public function testStatusLabelsAndBadgeClassesMatchPhase1Mapping(): void
    {
        self::assertSame('Open', status_label('pending'));
        self::assertSame('Assigned', status_label('accepted'));
        self::assertSame('In Progress', status_label('in_progress'));
        self::assertSame('cancelled', status_badge_class('expired'));
        self::assertSame('in_progress', status_badge_class('in_progress'));
    }

    public function testEscapingAndMoneyFormatting(): void
    {
        self::assertSame('&lt;b&gt;&#039;x&#039;&lt;/b&gt;', e("<b>'x'</b>"));
        self::assertSame('', e(null));
        self::assertSame('1,200 EGP', egp(1200));
    }
}

final class NeedsSessionAndView
{
    public function __construct(public Session $session, public View $view)
    {
    }
}
