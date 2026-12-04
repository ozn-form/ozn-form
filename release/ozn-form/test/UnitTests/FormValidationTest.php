<?php
namespace OznForm\test\UnitTests;

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../lib/FormValidation.php';

use OznForm\lib\FormValidation;
use PHPUnit\Framework\TestCase;

/**
 * issue #46: validate_condition を持つ項目で、値が送信されない（未選択ラジオ等）場合に
 * required が検証されずに通ってしまう問題の回帰テスト
 */
class FormValidationTest extends TestCase
{
    private $condition = ['need_gift' => ['required', 'equals_value:有']];

    private function run_gift($values, $condition = null)
    {
        $v = new FormValidation();
        $result = $v->run('gift_type', $values, ['required'], 'ギフトの種類', $condition);
        return [$result, $v];
    }

    public function testConditionMetAndKeyMissingIsInvalid()
    {
        list($result, $v) = $this->run_gift(['need_gift' => '有'], $this->condition);
        $this->assertFalse($result);
        $this->assertArrayHasKey('gift_type', $v->errorMessages());
    }

    public function testConditionMetAndEmptyStringIsInvalid()
    {
        list($result) = $this->run_gift(['need_gift' => '有', 'gift_type' => ''], $this->condition);
        $this->assertFalse($result);
    }

    public function testConditionMetAndValuePresentIsValid()
    {
        list($result) = $this->run_gift(['need_gift' => '有', 'gift_type' => 'A'], $this->condition);
        $this->assertTrue($result);
    }

    public function testConditionNotMetSkipsValidation()
    {
        list($result) = $this->run_gift(['need_gift' => '無'], $this->condition);
        $this->assertTrue($result);
    }

    public function testConditionTargetUnselectedSkipsValidation()
    {
        list($result) = $this->run_gift([], $this->condition);
        $this->assertTrue($result);
    }

    public function testNoConditionAndKeyMissingIsInvalid()
    {
        list($result) = $this->run_gift([]);
        $this->assertFalse($result);
    }

    public function testOptionalRuleIsNotAffectedByMissingKey()
    {
        $v = new FormValidation();
        $this->assertTrue($v->run('mail', [], ['email'], 'メール', null));
    }

    public function testValidatePageFormDetectsMissingRadio()
    {
        $config = $this->getMockBuilder(\OznForm\lib\FormConfig::class)
            ->disableOriginalConstructor()
            ->getMock();
        $config->method('pageForms')->willReturn([
            'gift_type' => [
                'label'              => 'ギフトの種類',
                'validate_condition' => $this->condition,
                'validates'          => ['required'],
                'error_messages'     => [],
            ],
        ]);

        $v = new FormValidation();
        $this->assertFalse($v->validatePageForm('index', ['need_gift' => '有'], $config));
    }
}
