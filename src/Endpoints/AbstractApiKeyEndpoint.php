<?php

namespace PinaUsers\Endpoints;

use Pina\Controls\Record\RecordForm;
use Pina\Http\RichEndpoint;
use Pina\Response;
use PinaUsers\SQL\UserApiKeyGateway;

use function Pina\__;

abstract class AbstractApiKeyEndpoint extends RichEndpoint
{
    abstract protected function getUserId();

    public function title()
    {
        return 'API KEY';
    }

    /**
     * @return RecordForm
     * @throws \Exception
     */
    public function index()
    {
        $this->makeCollectionComposer($this->title())->index($this->location());

        $record = UserApiKeyGateway::instance()
            ->whereBy('user_id', $this->getUserId())
            ->firstDataRecord();

        $view = $this->makeRecordForm($this->location()->link('@'), 'post', $record);
        $view->getButtonRow()->getMain()->setTitle(__('Сгенерировать'));

        return $view->addClass('section')->wrap($this->makeSidebarWrapper());
    }

    /**
     * @return Response
     * @throws \Exception
     */
    public function store()
    {
        UserApiKeyGateway::instance()->replaceForUser($this->getUserId());

        return Response::ok()->json();
    }
}
