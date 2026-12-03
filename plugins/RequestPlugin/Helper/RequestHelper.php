<?php

namespace Kanboard\Plugin\RequestPlugin\Helper;

use Kanboard\Core\Base;
use Kanboard\Plugin\RequestPlugin\Model\RequestModel;

class RequestHelper extends Base
{
    public function getRequestsForTask($taskId)
    {
        $model = new RequestModel($this->container);
        return $model->getBySourceTask((int) $taskId);
    }
}
