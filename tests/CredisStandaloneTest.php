<?php

require_once dirname(__FILE__).'/CredisTest.php';

class CredisStandaloneTest extends CredisTest
{
    protected $useStandalone = true;

    public function testHashFieldTypes()
    {
        $fields = array('' => 'blank', '00' => 'zero', 0 => '', -2 => 'two', "a\0b" => "x\0y");
        $this->credis->hMSet('mixed', $fields);
        $actual = $this->credis->hGetAll('mixed');
        ksort($fields, SORT_STRING);
        ksort($actual, SORT_STRING);
        $this->assertSame($fields, $actual);
        $this->assertSame(array(), $this->credis->hGetAll('missing'));
    }

    public function testHashPipelineAfterWrongType()
    {
        $this->credis->set('string', 'value');
        $this->credis->hSet('hash', 'field', 'value');

        $results = $this->credis->pipeline()->hGetAll('string')->hGetAll('hash')->exec();

        $this->assertSame(array(array(), array('field' => 'value')), $results);
    }

    public function testPersistentConnectionsOnStandAloneTcpConnection()
    {
        $this->credis->close();
        $this->credis = new Credis_Client('tcp://'.$this->redisConfig[0]['host'] . ':' . $this->redisConfig[0]['port'] . '/persistent');
        $this->credis->forceStandalone();
        $this->credis->set('key', 'value');
        $this->assertEquals('value', $this->credis->get('key'));
    }

    public function testPersistentvsNonPersistent()
    {
        $this->assertTrue(true);
    }

    public function testStandAloneArgumentsExtra()
    {
        $this->assertTrue($this->credis->hMSet('hash', array('field1' => 'value1', 'field2' => 'value2'), 'field3', 'value3'));
        $this->assertEquals(array('field1' => 'value1', 'field2' => 'value2', 'field3' => 'value3'), $this->credis->hMGet('hash', array('field1','field2','field3')));
    }

    public function testStandAloneMultiPipelineThrowsException()
    {
        $this->setExpectedExceptionShim('CredisException', 'A pipeline is already in use and only one pipeline is supported.');
        $this->credis->pipeline()->pipeline();
    }
}
