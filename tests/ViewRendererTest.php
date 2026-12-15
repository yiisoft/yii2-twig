<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\twig;

use Override;
use yii\helpers\FileHelper;
use yii\web\AssetManager;
use yii\web\View;
use Yii;
use yiiunit\twig\data\Order;
use yiiunit\twig\data\Singer;

/**
 * Tests Twig view renderer
 *
 * @author Alexander Makarov <sam@rmcreative.ru>
 * @author Carsten Brandt <mail@cebe.cc>
 */
final class ViewRendererTest extends TestCase
{
    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Order::setUp();
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->mockWebApplication();
    }

    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();
        FileHelper::removeDirectory(Yii::getAlias('@runtime/assets'));
    }

    /**
     * https://github.com/yiisoft/yii2/issues/1755
     */
    public function testLayoutAssets(): void
    {
        $view = $this->mockView();
        $level = ob_get_level();
        $content = $view->renderFile('@yiiunit/twig/views/layout.twig');
        $this->assertSame($level, ob_get_level());

        $this->assertMatchesRegularExpression('#<script src="/assets/[0-9a-z]+/jquery\\.js"></script>\s*</body>#', $content);
    }

    public function testAppGlobal(): void
    {
        $view = $this->mockView();
        $content = $view->renderFile('@yiiunit/twig/views/layout.twig');

        $this->assertNotNull(Yii::$app);
        $this->assertStringContainsString('<meta charset="' . Yii::$app->charset . '"/>', $content);
    }

    /**
     * https://github.com/yiisoft/yii2/issues/3877
     */
    public function testLexerOptions(): void
    {
        $view = $this->mockView();
        $content = $view->renderFile('@yiiunit/twig/views/comments.twig');

        $this->assertStringNotContainsString('CUSTOM_LEXER_TWIG_COMMENT', $content);
        $this->assertStringContainsString('DEFAULT_TWIG_COMMENT', $content);
    }

    public function testForm(): void
    {
        $view = $this->mockView();
        $model = new Singer();
        $content = $view->renderFile('@yiiunit/twig/views/form.twig', ['model' => $model]);
        $this->assertMatchesRegularExpression('#<form id="login-form" class="form-horizontal" action="/form-handler" method="post">.*?</form>#s', $content);
    }

    public function testCalls(): void
    {
        $view = $this->mockView();
        $model = new Singer();
        $content = $view->renderFile('@yiiunit/twig/views/calls.twig', ['model' => $model]);
        $this->assertStringNotContainsString('silence', $content, 'silence should not be echoed when void() used');
        $this->assertStringContainsString('echo', $content);
        $this->assertStringContainsString('variable', $content);
    }

    public function testInheritance(): void
    {
        $view = $this->mockView();
        $content = $view->renderFile('@yiiunit/twig/views/extends2.twig');
        $this->assertStringContainsString('Hello, I\'m inheritance test!', $content);
        $this->assertStringContainsString('extends2 block', $content);
        $this->assertStringNotContainsString('extends1 block', $content);

        $content = $view->renderFile('@yiiunit/twig/views/extends3.twig');
        $this->assertStringContainsString('Hello, I\'m inheritance test!', $content);
        $this->assertStringContainsString('extends3 block', $content);
        $this->assertStringNotContainsString('extends1 block', $content);
    }

    public function testChangeTitle(): void
    {
        $view = $this->mockView();
        $view->title = 'Original title';

        $content = $view->renderFile('@yiiunit/twig/views/changeTitle.twig');
        $this->assertStringContainsString('New title', $content);
        $this->assertStringNotContainsString('Original title', $content);
    }

    public function testNullsInAr(): void
    {
        $view = $this->mockView();
        $order = new Order();
        $content = $view->renderFile('@yiiunit/twig/views/nulls.twig', ['order' => $order]);
        $this->assertSame('', $content);
    }

    public function testPropertyAccess(): void
    {
        $view = $this->mockView();
        $order = new Order();
        $order->total = '42';
        $content = $view->renderFile('@yiiunit/twig/views/property.twig', ['order' => $order]);
        $this->assertStringContainsString('42', $content);
    }

    public function testSimpleFilters(): void
    {
        $view = $this->mockView();
        $content = $view->renderFile('@yiiunit/twig/views/simpleFilters1.twig');
        $this->assertSame('Gjvt', $content);
        $content = $view->renderFile('@yiiunit/twig/views/simpleFilters2.twig');
        $this->assertSame('val42', $content);
        $content = $view->renderFile('@yiiunit/twig/views/simpleFilters3.twig');
        $this->assertSame('Gjvt', $content);
        $content = $view->renderFile('@yiiunit/twig/views/simpleFilters4.twig');
        $this->assertSame('val42', $content);
        $content = $view->renderFile('@yiiunit/twig/views/simpleFilters5.twig');
        $this->assertSame('Gjvt', $content);
    }

    public function testSimpleFunctions(): void
    {
        $view = $this->mockView();
        $content = $view->renderFile('@yiiunit/twig/views/simpleFunctions1.twig');
        $this->assertSame('Gjvt', $content);
        $content = $view->renderFile('@yiiunit/twig/views/simpleFunctions2.twig');
        $this->assertSame('val43', $content);
        $content = $view->renderFile('@yiiunit/twig/views/simpleFunctions3.twig');
        $this->assertSame('Gjvt', $content);
        $content = $view->renderFile('@yiiunit/twig/views/simpleFunctions4.twig');
        $this->assertSame('val43', $content);
        $content = $view->renderFile('@yiiunit/twig/views/simpleFunctions5.twig');
        $this->assertSame('6', $content);
    }

    public function testTranslation(): void
    {
        $view = $this->mockView();
        $content = $view->renderFile('@yiiunit/twig/views/t.twig');
        $this->assertStringContainsString('test&lt;br&gt;', $content);
    }

    public function testHtmlExtension(): void
    {
        $params = [
            'options' => [
                'class' => 'btn btn-default',
                'style' => 'color:red; font-size: 24px'
            ]
        ];
        $view = $this->mockView();
        $content = $view->renderFile('@yiiunit/twig/views/html/add_class.twig', $params);
        $this->assertSame('btn btn-default btn-primary', $content);
        $content = $view->renderFile('@yiiunit/twig/views/html/remove_class.twig', $params);
        $this->assertSame('btn', $content);
        $content = $view->renderFile('@yiiunit/twig/views/html/add_style.twig', $params);
        $this->assertSame('color: red; font-size: 24px; display: none;', $content);
        $content = $view->renderFile('@yiiunit/twig/views/html/remove_style.twig', $params);
        $this->assertSame('color: red; font-size: 24px;/color: red; font-size: 24px;', $content);
        $content = $view->renderFile('@yiiunit/twig/views/html/anchor.twig');
        $this->assertSame("<a class=\"btn\" href=\"/site/index\">Button</a>\n", $content);
    }

    public function testRegisterAssetBundle(): void
    {
        $view = $this->mockView();
        $content = $view->renderFile('@yiiunit/twig/views/register_asset_bundle.twig');
        $this->assertSame(Yii::getAlias('@bower/jquery/dist'), $content);
    }

    public function testPath(): void
    {
        $this->mockWebApplication([
            'components' => [
                'urlManager' => [
                    'cache' => false,
                    'enablePrettyUrl' => true,
                    'enableStrictParsing' => true,
                    'showScriptName' => false,
                    'rules' => [
                        'GET mypath' => 'mycontroller/myaction',
                        'GET mypath2/<myparam>' => 'mycontroller2/myaction2'
                    ],
                ]
            ]
        ]);
        $view = $this->mockView();
        $this->assertSame('/mypath?myparam=123', $view->renderFile('@yiiunit/twig/views/path/pathWithParams.twig'));//bc
        $this->assertSame('/mypath2/123', $view->renderFile('@yiiunit/twig/views/path/path2WithParams.twig'));//bc
        $this->assertSame('/some/custom/path', $view->renderFile('@yiiunit/twig/views/path/pathCustom.twig'));

        //to resolve url as a route first arg should be an array
        $this->assertSame('/mycontroller/myaction', $view->renderFile('@yiiunit/twig/views/path/pathWithoutParams.twig'));

        $this->assertSame('/mypath', $view->renderFile('@yiiunit/twig/views/path/pathWithoutParamsAsArray.twig'));
        $this->assertSame('/mypath?myparam=123', $view->renderFile('@yiiunit/twig/views/path/pathWithParamsAsArray.twig'));
        $this->assertSame('/mypath2/123', $view->renderFile('@yiiunit/twig/views/path/path2WithParamsAsArray.twig'));
    }

    public function testUrl(): void
    {
        $this->mockWebApplication([
            'components' => [
                'request' => ['hostInfo' => 'http://testurl.com'],
                'urlManager' => [
                    'cache' => false,
                    'enablePrettyUrl' => true,
                    'enableStrictParsing' => true,
                    'showScriptName' => false,
                    'rules' => [
                        'GET mypath' => 'mycontroller/myaction',
                        'GET mypath2/<myparam>' => 'mycontroller2/myaction2'
                    ],
                ]
            ]
        ]);

        $view = $this->mockView();
        $this->assertSame('http://testurl.com/mypath?myparam=123', $view->renderFile('@yiiunit/twig/views/url/urlWithParams.twig'));//bc
        $this->assertSame('http://testurl.com/mypath2/123', $view->renderFile('@yiiunit/twig/views/url/url2WithParams.twig'));//bc
        $this->assertSame('http://testurl.com/some/custom/path', $view->renderFile('@yiiunit/twig/views/url/urlCustom.twig'));

        //to resolve url as a route first arg should be an array
        $this->assertSame('http://testurl.com/mycontroller/myaction', $view->renderFile('@yiiunit/twig/views/url/urlWithoutParams.twig'));

        $this->assertSame('http://testurl.com/mypath', $view->renderFile('@yiiunit/twig/views/url/urlWithoutParamsAsArray.twig'));
        $this->assertSame('http://testurl.com/mypath?myparam=123', $view->renderFile('@yiiunit/twig/views/url/urlWithParamsAsArray.twig'));
        $this->assertSame('http://testurl.com/mypath2/123', $view->renderFile('@yiiunit/twig/views/url/url2WithParamsAsArray.twig'));
    }

    public function testStaticAndConsts(): void
    {
        $view = $this->mockView();
        $view->renderers['twig']['globals']['staticClass'] = ['class' => \yiiunit\twig\data\StaticAndConsts::class];
        $content = $view->renderFile('@yiiunit/twig/views/staticAndConsts.twig');
        $this->assertStringContainsString('I am a const!', $content);
        $this->assertStringContainsString('I am a static var!', $content);
        $this->assertStringContainsString('I am a static function with param pam-param!', $content);
    }

    public function testDate(): void
    {
        $view = $this->mockView();
        $date = new \DateTimeImmutable('2024-02-29');
        $content = $view->renderFile('@yiiunit/twig/views/date.twig', compact('date'));
        $this->assertSame($date->format('Y-m-d'), $content);
    }

    private function mockView(): View
    {
        return new View([
            'renderers' => [
                'twig' => [
                    'class' => 'yii\twig\ViewRenderer',
                    'options' => [
                        'cache' => false,
                    ],
                    'globals' => [
                        'pos_begin' => View::POS_BEGIN,
                    ],
                    'functions' => [
                        't' => '\Yii::t',
                        'json_encode' => '\yii\helpers\Json::encode',
                        new \Twig\TwigFunction('rot13', 'str_rot13'),
                        new \Twig\TwigFunction('add_*', static fn (string $symbols, string $val): string => $val . $symbols, ['is_safe' => ['html']]),
                        'callable_rot13' => str_rot13(...),
                        'callable_add_*' => static fn (string $symbols, string $val): string => $val . $symbols,
                        'callable_sum' => static fn (int $a, int $b): int => $a + $b
                    ],
                    'filters' => [
                        'string_rot13' => 'str_rot13',
                        new \Twig\TwigFilter('rot13', 'str_rot13'),
                        new \Twig\TwigFilter('add_*', static fn (string $symbols, string $val): string => $val . $symbols, ['is_safe' => ['html']]),
                        'callable_rot13' => str_rot13(...),
                        'callable_add_*' => static fn (string $symbols, string $val): string => $val . $symbols
                    ],
                    'lexerOptions' => [
                        'tag_comment' => [ '{*', '*}' ],
                    ],
                    'extensions' => [
                        '\yii\twig\html\HtmlHelperExtension'
                    ]
                ],
            ],
            'assetManager' => $this->mockAssetManager(),
        ]);
    }

    private function mockAssetManager(): AssetManager
    {
        $assetDir = Yii::getAlias('@runtime/assets');
        if (!is_dir($assetDir)) {
            mkdir($assetDir, 0777, true);
        }

        return new AssetManager([
            'basePath' => $assetDir,
            'baseUrl' => '/assets',
        ]);
    }
}
